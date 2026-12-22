<?php

namespace AquaVault\Afterpay\Http\Controllers;

use AquaVault\Afterpay\Exceptions\AfterpayRejectedException;
use AquaVault\Afterpay\Payment\Afterpay;
use AquaVault\Afterpay\Services\AfterpayClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;
use Webkul\Checkout\Facades\Cart;
use Webkul\Shop\Http\Controllers\Controller;

class AfterpayController extends Controller
{
    /**
     * Seconds a pending checkout stays cached.
     */
    public const CHECKOUT_TTL = 10800;

    /**
     * Create a new controller instance.
     */
    public function __construct(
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
        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Send the customer back to the cart when they cancel on Afterpay.
     */
    public function cancel(): RedirectResponse
    {
        return redirect()->route('shop.checkout.cart.index');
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
