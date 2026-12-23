<?php

namespace AquaVault\Afterpay\Payment;

use AquaVault\Afterpay\Services\AfterpayClient;
use Illuminate\Support\Facades\Storage;
use Webkul\Payment\Payment\Payment;

class Afterpay extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'afterpay';

    /**
     * Get the URL the customer is sent to after choosing Afterpay.
     */
    public function getRedirectUrl(): string
    {
        return route('afterpay.redirect');
    }

    /**
     * Check if Afterpay can be offered for the current cart.
     */
    public function isAvailable(): bool
    {
        if (
            ! parent::isAvailable()
            || ! $this->hasValidCredentials()
        ) {
            return false;
        }

        $cart = $this->getCart();

        if (
            ! $cart
            || $cart->cart_currency_code !== AfterpayClient::CURRENCY
            || $cart->base_currency_code !== AfterpayClient::CURRENCY
        ) {
            return false;
        }

        return $this->isWithinLimits((float) $cart->base_grand_total);
    }

    /**
     * Check if the merchant ID and secret key are both configured.
     */
    public function hasValidCredentials(): bool
    {
        return (bool) $this->getConfigData('merchant_id')
            && (bool) $this->getConfigData('secret_key');
    }

    /**
     * Get the payment method title.
     */
    public function getTitle(): string
    {
        return $this->getConfigData('title') ?: trans('afterpay::app.title');
    }

    /**
     * Get the payment method description.
     */
    public function getDescription(): string
    {
        return $this->getConfigData('description') ?: trans('afterpay::app.description');
    }

    /**
     * Get the uploaded image, or the logo shipped with the package.
     */
    public function getImage(): string
    {
        $image = $this->getConfigData('image');

        if ($image) {
            return Storage::url($image);
        }

        return 'data:image/svg+xml;base64,'.base64_encode(file_get_contents(__DIR__.'/../Resources/assets/images/afterpay.svg'));
    }

    /**
     * Check a total against Afterpay's limits, allowing it when they cannot be read.
     */
    protected function isWithinLimits(float $total): bool
    {
        $limits = $this->client()->limits();

        if ($limits === null) {
            return true;
        }

        return $total <= $limits['maximum']
            && $total >= ($limits['minimum'] ?? 0);
    }

    /**
     * Resolve the Afterpay API client bound to this payment method.
     */
    protected function client(): AfterpayClient
    {
        return app(AfterpayClient::class, ['afterpay' => $this]);
    }
}
