<?php

namespace AquaVault\ZipPay\Http\Controllers;

use AquaVault\ZipPay\Exceptions\ZipRejectedException;
use AquaVault\ZipPay\Exceptions\ZipUnavailableException;
use AquaVault\ZipPay\Payment\Zip;
use AquaVault\ZipPay\Services\ZipClient;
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

class ZipController extends Controller
{
    /**
     * Seconds a pending checkout stays cached.
     */
    public const CHECKOUT_TTL = 10800;

    /**
     * Seconds the order lock is held, longer than a fully retried charge and refund.
     */
    public const LOCK_SECONDS = 200;

    /**
     * Charge states Zip documents as successful.
     */
    public const SUCCESSFUL_STATES = ['approved', 'captured', 'authorised'];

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
        protected Zip $zip,
        protected ZipClient $zipClient,
    ) {}

    /**
     * Send the customer to the Zip hosted checkout.
     */
    public function redirect(): RedirectResponse
    {
        if (! $this->zip->hasValidCredentials()) {
            return $this->backToCart('provide-credentials');
        }

        $cart = Cart::getCart();

        if (! $cart) {
            return $this->backToCart('cart-not-found');
        }

        if (
            $cart->payment?->method !== $this->zip->getCode()
            || ! $this->zip->isAvailable()
        ) {
            return $this->backToCart('not-available');
        }

        if (Cart::requiresSignInToCheckout()) {
            return redirect()->route('shop.checkout.onepage.index', request()->only('buy_now'));
        }

        try {
            $checkout = $this->zipClient->createCheckout($cart);
        } catch (Throwable $exception) {
            Log::error('Zip checkout could not be created.', [
                'cart_id' => $cart->id,
                'message' => $exception->getMessage(),
                'error_code' => $exception instanceof ZipRejectedException ? $exception->errorCode : null,
            ]);

            return $this->backToCart('checkout-failed');
        }

        if (
            empty($checkout['id'])
            || empty($checkout['uri'])
        ) {
            Log::error('Zip returned a checkout without an id or link.', ['cart_id' => $cart->id]);

            return $this->backToCart('checkout-failed');
        }

        Cache::put('zip.checkout.'.$checkout['id'], [
            'cart_id' => $cart->id,
            'base_grand_total' => (string) $cart->base_grand_total,
        ], self::CHECKOUT_TTL);

        return redirect()->away($checkout['uri']);
    }

    /**
     * Charge the payment and place the order when the customer comes back from Zip.
     */
    public function return(): RedirectResponse
    {
        $checkoutId = (string) request()->query('checkoutId');

        $result = strtolower((string) request()->query('result'));

        if (in_array($result, ['declined', 'referred'], true)) {
            return $this->backToCart($result);
        }

        if ($result !== 'approved') {
            return $this->backToCart('cancelled');
        }

        $pending = Cache::get('zip.checkout.'.$checkoutId);

        if (! $pending) {
            return $this->backToCart('invalid-checkout');
        }

        if (! empty($pending['refund_pending'])) {
            return $this->backToCart('refund-pending');
        }

        try {
            $outcome = $this->placeOrder((int) $pending['cart_id'], (string) $pending['base_grand_total'], $checkoutId);
        } catch (LockTimeoutException) {
            $order = $this->orderRepository->findOneWhere(['cart_id' => (int) $pending['cart_id']]);

            return $order ? $this->orderPlaced($order) : $this->backToCart('unconfirmed');
        } catch (Throwable $exception) {
            Log::error('Zip payment could not be charged.', [
                'cart_id' => $pending['cart_id'],
                'zip_checkout_id' => $checkoutId,
                'message' => $exception->getMessage(),
            ]);

            return $this->backToCart('payment-failed');
        }

        if (is_string($outcome)) {
            return $this->backToCart($outcome);
        }

        return $this->orderPlaced($outcome);
    }

    /**
     * Charge the payment and turn the cart into an order once, however many times the customer returns; a string result is the error key.
     */
    protected function placeOrder(int $cartId, string $baseGrandTotal, string $checkoutId): OrderContract|string
    {
        return Cache::lock('zip.order.'.$cartId, self::LOCK_SECONDS)->block($this->lockWaitSeconds, function () use ($cartId, $baseGrandTotal, $checkoutId) {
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

            $charge = $this->chargePayment($checkoutId, $cartId, $baseGrandTotal);

            if (is_string($charge)) {
                return $charge;
            }

            Log::info('zip.charged', [
                'zip_charge_id' => $charge['id'],
                'zip_checkout_id' => $checkoutId,
                'cart_id' => $cartId,
            ]);

            try {
                if ($order = $this->orderRepository->findOneWhere(['cart_id' => $cartId])) {
                    return $order;
                }

                return DB::transaction(fn () => $this->createOrder($charge, $checkoutId));
            } catch (Throwable $exception) {
                Log::error('zip.order_failed_after_charge', [
                    'zip_charge_id' => $charge['id'],
                    'zip_checkout_id' => $checkoutId,
                    'cart_id' => $cartId,
                    'message' => $exception->getMessage(),
                ]);

                return $this->refundCharge($charge, $checkoutId, $cartId, $baseGrandTotal);
            }
        });
    }

    /**
     * Charge the approved checkout; a string result is the error key.
     *
     * @return array<string, mixed>|string
     */
    protected function chargePayment(string $checkoutId, int $cartId, string $baseGrandTotal): array|string
    {
        try {
            $charge = $this->zipClient->charge($checkoutId, $baseGrandTotal, (string) $cartId);
        } catch (ZipUnavailableException $exception) {
            Log::critical('zip.charge_unconfirmed', [
                'zip_checkout_id' => $checkoutId,
                'cart_id' => $cartId,
                'message' => $exception->getMessage(),
            ]);

            return 'unconfirmed';
        } catch (ZipRejectedException $exception) {
            Log::warning('zip.charge_rejected', [
                'zip_checkout_id' => $checkoutId,
                'cart_id' => $cartId,
                'message' => $exception->getMessage(),
                'error_code' => $exception->errorCode,
            ]);

            Cache::forget('zip.checkout.'.$checkoutId);

            return 'payment-failed';
        }

        $state = $charge['state'] ?? null;

        if (! in_array($state, self::SUCCESSFUL_STATES, true)) {
            Log::warning('zip.unexpected_charge_state', [
                'zip_checkout_id' => $checkoutId,
                'cart_id' => $cartId,
                'state' => $state,
            ]);

            return 'payment-failed';
        }

        if (empty($charge['id'])) {
            Log::critical('zip.charged_without_id', [
                'zip_checkout_id' => $checkoutId,
                'cart_id' => $cartId,
            ]);

            return 'unconfirmed';
        }

        return $charge;
    }

    /**
     * Refund a charge whose order could not be saved; returns the error key for the customer.
     *
     * @param  array<string, mixed>  $charge
     */
    protected function refundCharge(array $charge, string $checkoutId, int $cartId, string $baseGrandTotal): string
    {
        $amount = $baseGrandTotal;

        if (
            isset($charge['amount'])
            && is_numeric($charge['amount'])
        ) {
            $amount = (string) $charge['amount'];
        }

        try {
            $this->zipClient->refund((string) $charge['id'], $amount, (string) $cartId, ZipClient::idempotencyKey('refund', $checkoutId));
        } catch (Throwable $exception) {
            Log::critical('zip.refund_failed_after_charge', [
                'zip_charge_id' => $charge['id'],
                'zip_checkout_id' => $checkoutId,
                'cart_id' => $cartId,
                'amount' => $amount,
                'message' => $exception->getMessage(),
            ]);

            $this->rememberPendingCheckout($checkoutId, $cartId, fn () => Cache::put('zip.checkout.'.$checkoutId, [
                'cart_id' => $cartId,
                'base_grand_total' => $baseGrandTotal,
                'refund_pending' => true,
            ], self::CHECKOUT_TTL));

            return 'refund-pending';
        }

        $this->rememberPendingCheckout($checkoutId, $cartId, fn () => Cache::forget('zip.checkout.'.$checkoutId));

        return 'refunded';
    }

    /**
     * Update the pending checkout after a refund attempt, logging a cache failure instead of hiding what happened to the money.
     */
    protected function rememberPendingCheckout(string $checkoutId, int $cartId, callable $update): void
    {
        try {
            $update();
        } catch (Throwable $exception) {
            Log::error('zip.pending_checkout_not_updated', [
                'zip_checkout_id' => $checkoutId,
                'cart_id' => $cartId,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Create the processing order with its invoice and transaction from a successful charge.
     *
     * @param  array<string, mixed>  $charge
     */
    protected function createOrder(array $charge, string $checkoutId): OrderContract
    {
        $data = (new OrderResource(Cart::getCart()))->jsonSerialize();

        $data['payment']['method'] = $this->zip->getCode();

        $data['payment']['method_title'] = $this->zip->getTitle();

        $data['payment']['additional'] = $paymentData = [
            'zip_charge_id' => $charge['id'],
            'zip_checkout_id' => $checkoutId,
            'zip_receipt_number' => $charge['receipt_number'] ?? null,
            'zip_state' => $charge['state'] ?? null,
        ];

        $order = $this->orderRepository->create($data);

        $this->orderRepository->update(['status' => Order::STATUS_PROCESSING], $order->id);

        if ($order->canInvoice()) {
            $invoice = $this->invoiceRepository->create($this->prepareInvoiceData($order));

            $this->orderTransactionRepository->create([
                'transaction_id' => $charge['id'],
                'status' => $charge['state'] ?? null,
                'type' => $this->zip->getCode(),
                'payment_method' => $this->zip->getCode(),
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

        session()->flash('success', trans('zip::app.response.payment-success'));

        return redirect()->route('shop.checkout.onepage.success');
    }

    /**
     * Send the customer back to the cart with a translated error.
     */
    protected function backToCart(string $key): RedirectResponse
    {
        session()->flash('error', trans('zip::app.response.'.$key));

        return redirect()->route('shop.checkout.cart.index');
    }
}
