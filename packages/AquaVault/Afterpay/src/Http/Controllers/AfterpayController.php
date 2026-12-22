<?php

namespace AquaVault\Afterpay\Http\Controllers;

use AquaVault\Afterpay\Exceptions\AfterpayRejectedException;
use AquaVault\Afterpay\Exceptions\AfterpayUnavailableException;
use AquaVault\Afterpay\Payment\Afterpay;
use AquaVault\Afterpay\Services\AfterpayClient;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;
use Webkul\Sales\Transformers\OrderResource;
use Webkul\Shop\Http\Controllers\Controller;

class AfterpayController extends Controller
{
    /**
     * Seconds a pending checkout stays cached.
     */
    public const CHECKOUT_TTL = 10800;

    /**
     * Seconds the order lock is held, longer than the capture timeout.
     */
    public const LOCK_SECONDS = 200;

    /**
     * Seconds a returning customer waits for the order lock.
     */
    protected int $lockWaitSeconds = 10;

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected CartRepository $cartRepository,
        protected OrderRepository $orderRepository,
        protected OrderTransactionRepository $orderTransactionRepository,
        protected InvoiceRepository $invoiceRepository,
        protected Afterpay $afterpay,
        protected AfterpayClient $afterpayClient,
    ) {}

    /**
     * Send the customer to the Afterpay hosted checkout.
     */
    public function redirect(): RedirectResponse
    {
        if (! $this->afterpay->hasValidCredentials()) {
            return $this->backToCart('provide-credentials');
        }

        $cart = Cart::getCart();

        if (! $cart) {
            return $this->backToCart('cart-not-found');
        }

        if (
            $cart->payment?->method !== $this->afterpay->getCode()
            || ! $this->afterpay->isAvailable()
        ) {
            return $this->backToCart('not-available');
        }

        if (Cart::requiresSignInToCheckout()) {
            return redirect()->route('shop.checkout.onepage.index', request()->only('buy_now'));
        }

        try {
            $checkout = $this->afterpayClient->createCheckout($cart);
        } catch (Throwable $exception) {
            Log::error('Afterpay checkout could not be created.', [
                'cart_id' => $cart->id,
                'message' => $exception->getMessage(),
                'error_code' => $exception instanceof AfterpayRejectedException ? $exception->errorCode : null,
            ]);

            return $this->backToCart('checkout-failed');
        }

        if (
            empty($checkout['token'])
            || empty($checkout['redirectCheckoutUrl'])
        ) {
            Log::error('Afterpay returned a checkout without a token or link.', ['cart_id' => $cart->id]);

            return $this->backToCart('checkout-failed');
        }

        Cache::put('afterpay.checkout.'.$checkout['token'], [
            'cart_id' => $cart->id,
            'base_grand_total' => (string) $cart->base_grand_total,
        ], self::CHECKOUT_TTL);

        return redirect()->away($checkout['redirectCheckoutUrl']);
    }

    /**
     * Capture the payment and place the order when the customer returns.
     */
    public function confirm(): RedirectResponse
    {
        $token = (string) request()->query('orderToken');

        if (request()->query('status') !== 'SUCCESS') {
            return $this->cancel();
        }

        $pending = Cache::get('afterpay.checkout.'.$token);

        if (! $pending) {
            return $this->backToCart('invalid-token');
        }

        if (! empty($pending['refund_pending'])) {
            return $this->backToCart('refund-pending');
        }

        try {
            $result = $this->placeOrder((int) $pending['cart_id'], (string) $pending['base_grand_total'], $token);
        } catch (LockTimeoutException) {
            $order = $this->orderRepository->findOneWhere(['cart_id' => (int) $pending['cart_id']]);

            return $order ? $this->orderPlaced($order) : $this->backToCart('unconfirmed');
        } catch (Throwable $exception) {
            Log::error('Afterpay payment could not be captured.', [
                'cart_id' => $pending['cart_id'],
                'afterpay_token' => $token,
                'message' => $exception->getMessage(),
            ]);

            return $this->backToCart('payment-failed');
        }

        if (is_string($result)) {
            return $this->backToCart($result);
        }

        return $this->orderPlaced($result);
    }

    /**
     * Send the customer back to the cart when they cancel on Afterpay.
     */
    public function cancel(): RedirectResponse
    {
        return $this->backToCart('cancelled');
    }

    /**
     * Capture the payment and turn the cart into an order once, however many times the customer returns; a string result is the error key.
     */
    protected function placeOrder(int $cartId, string $baseGrandTotal, string $token): OrderContract|string
    {
        return Cache::lock('afterpay.order.'.$cartId, self::LOCK_SECONDS)->block($this->lockWaitSeconds, function () use ($cartId, $baseGrandTotal, $token) {
            if ($order = $this->orderRepository->findOneWhere(['cart_id' => $cartId])) {
                return $order;
            }

            $cart = $this->cartRepository->find($cartId);

            if (
                ! $cart
                || (
                    ! $cart->is_active
                    && ! $cart->is_buy_now
                )
            ) {
                return 'cart-processed';
            }

            Cart::setCart($cart);

            core()->setCurrentCurrency($cart->cart_currency_code);

            Cart::collectTotals();

            $cart = Cart::getCart();

            if (
                ! $cart
                || ! $this->cartStillTotals($cart, $baseGrandTotal)
            ) {
                return 'cart-changed';
            }

            $payment = $this->capturePayment($token, $cartId);

            if (is_string($payment)) {
                return $payment;
            }

            Log::info('afterpay.captured', [
                'afterpay_order_id' => $payment['id'],
                'afterpay_token' => $token,
                'cart_id' => $cartId,
            ]);

            try {
                if ($order = $this->orderRepository->findOneWhere(['cart_id' => $cartId])) {
                    return $order;
                }

                return DB::transaction(fn () => $this->createOrder($payment, $token));
            } catch (Throwable $exception) {
                Log::error('afterpay.order_failed_after_capture', [
                    'afterpay_order_id' => $payment['id'],
                    'afterpay_token' => $token,
                    'cart_id' => $cartId,
                    'message' => $exception->getMessage(),
                ]);

                return $this->refundCapturedPayment($payment, $token, $cartId, $baseGrandTotal);
            }
        });
    }

    /**
     * Capture the payment, retrying once when Afterpay does not answer; a string result is the error key.
     *
     * @return array<string, mixed>|string
     */
    protected function capturePayment(string $token, int $cartId): array|string
    {
        try {
            $payment = $this->captureWithRetry($token);
        } catch (AfterpayUnavailableException $exception) {
            Log::critical('afterpay.capture_unconfirmed', [
                'afterpay_token' => $token,
                'cart_id' => $cartId,
                'message' => $exception->getMessage(),
            ]);

            return 'unconfirmed';
        } catch (AfterpayRejectedException $exception) {
            Log::warning('afterpay.capture_rejected', [
                'afterpay_token' => $token,
                'cart_id' => $cartId,
                'message' => $exception->getMessage(),
                'error_code' => $exception->errorCode,
            ]);

            Cache::forget('afterpay.checkout.'.$token);

            return 'payment-failed';
        }

        $status = $payment['status'] ?? null;

        if ($status === 'DECLINED') {
            Cache::forget('afterpay.checkout.'.$token);

            return 'declined';
        }

        if ($status !== 'APPROVED') {
            Log::warning('afterpay.unexpected_capture_status', [
                'afterpay_token' => $token,
                'cart_id' => $cartId,
                'status' => $status,
            ]);

            return 'payment-failed';
        }

        if (empty($payment['id'])) {
            Log::critical('afterpay.approved_without_payment_id', [
                'afterpay_token' => $token,
                'cart_id' => $cartId,
            ]);

            return 'unconfirmed';
        }

        return $payment;
    }

    /**
     * Capture the payment, trying a second time when Afterpay is unavailable.
     *
     * @return array<string, mixed>
     */
    protected function captureWithRetry(string $token): array
    {
        try {
            return $this->afterpayClient->capture($token);
        } catch (AfterpayUnavailableException) {
            return $this->afterpayClient->capture($token);
        }
    }

    /**
     * Refund a captured payment whose order could not be saved; returns the error key for the customer.
     *
     * @param  array<string, mixed>  $payment
     */
    protected function refundCapturedPayment(array $payment, string $token, int $cartId, string $baseGrandTotal): string
    {
        $amount = isset($payment['originalAmount']['amount'])
            ? (string) $payment['originalAmount']['amount']
            : number_format((float) $baseGrandTotal, 2, '.', '');

        try {
            $this->afterpayClient->refund((string) $payment['id'], $amount, substr(hash('sha256', $token), 0, 32), (string) $cartId);
        } catch (Throwable $exception) {
            Log::critical('afterpay.refund_failed_after_capture', [
                'afterpay_order_id' => $payment['id'],
                'afterpay_token' => $token,
                'cart_id' => $cartId,
                'amount' => $amount,
                'message' => $exception->getMessage(),
            ]);

            $this->rememberPendingCheckout($token, $cartId, fn () => Cache::put('afterpay.checkout.'.$token, [
                'cart_id' => $cartId,
                'base_grand_total' => $baseGrandTotal,
                'refund_pending' => true,
            ], self::CHECKOUT_TTL));

            return 'refund-pending';
        }

        $this->rememberPendingCheckout($token, $cartId, fn () => Cache::forget('afterpay.checkout.'.$token));

        return 'refunded';
    }

    /**
     * Update the pending checkout after a refund attempt, logging a cache failure instead of hiding what happened to the money.
     */
    protected function rememberPendingCheckout(string $token, int $cartId, callable $update): void
    {
        try {
            $update();
        } catch (Throwable $exception) {
            Log::error('afterpay.pending_checkout_not_updated', [
                'afterpay_token' => $token,
                'cart_id' => $cartId,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Create the processing order with its invoice and transaction from an approved payment.
     *
     * @param  array<string, mixed>  $payment
     */
    protected function createOrder(array $payment, string $token): OrderContract
    {
        $data = (new OrderResource(Cart::getCart()))->jsonSerialize();

        $data['payment']['method'] = $this->afterpay->getCode();

        $data['payment']['method_title'] = $this->afterpay->getTitle();

        $data['payment']['additional'] = $paymentData = [
            'afterpay_order_id' => $payment['id'],
            'afterpay_token' => $token,
            'afterpay_status' => $payment['paymentState'] ?? null,
        ];

        $order = $this->orderRepository->create($data);

        $this->orderRepository->update(['status' => Order::STATUS_PROCESSING], $order->id);

        if ($order->canInvoice()) {
            $invoice = $this->invoiceRepository->create($this->prepareInvoiceData($order));

            $this->orderTransactionRepository->create([
                'transaction_id' => $payment['id'],
                'status' => $payment['paymentState'] ?? null,
                'type' => $this->afterpay->getCode(),
                'payment_method' => $this->afterpay->getCode(),
                'order_id' => $order->id,
                'invoice_id' => $invoice->id,
                'amount' => $order->base_grand_total,
                'data' => json_encode($paymentData),
            ]);
        }

        Cart::deActivateCart();

        return $order;
    }

    /**
     * Whether the cart still totals what it did when the payment started.
     */
    protected function cartStillTotals(CartContract $cart, string $baseGrandTotal): bool
    {
        return round((float) $baseGrandTotal, 4) === round((float) $cart->base_grand_total, 4);
    }

    /**
     * Prepare the invoice data for every item still to be invoiced.
     *
     * @return array<string, mixed>
     */
    protected function prepareInvoiceData(OrderContract $order): array
    {
        $invoiceData = ['order_id' => $order->id];

        foreach ($order->items as $item) {
            $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
        }

        return $invoiceData;
    }

    /**
     * Send the customer to the success page for their order.
     */
    protected function orderPlaced(OrderContract $order): RedirectResponse
    {
        session()->flash('order_id', $order->id);

        session()->flash('success', trans('afterpay::app.response.payment-success'));

        return redirect()->route('shop.checkout.onepage.success');
    }

    /**
     * Send the customer back to the cart with a translated error.
     */
    protected function backToCart(string $key): RedirectResponse
    {
        session()->flash('error', trans('afterpay::app.response.'.$key));

        return redirect()->route('shop.checkout.cart.index');
    }
}
