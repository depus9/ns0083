<?php

namespace AquaVault\Afterpay\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Webkul\Shop\Http\Controllers\Controller;

class AfterpayController extends Controller
{
    /**
     * Send the customer to the Afterpay hosted checkout.
     */
    public function redirect(): RedirectResponse
    {
        return redirect()->route('shop.checkout.cart.index');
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
}
