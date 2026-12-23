<?php

namespace AquaVault\ZipPay\Payment;

use AquaVault\ZipPay\Services\ZipClient;
use Illuminate\Support\Facades\Storage;
use Webkul\Payment\Payment\Payment;

class Zip extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'zip';

    /**
     * Get the URL the customer is sent to after choosing Zip.
     */
    public function getRedirectUrl(): string
    {
        return route('zip.redirect');
    }

    /**
     * Check if Zip can be offered for the current cart.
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
            || $cart->cart_currency_code !== ZipClient::CURRENCY
            || $cart->base_currency_code !== ZipClient::CURRENCY
        ) {
            return false;
        }

        return $this->isWithinLimits((float) $cart->base_grand_total);
    }

    /**
     * Check if the API key is configured.
     */
    public function hasValidCredentials(): bool
    {
        return (bool) $this->getConfigData('api_key');
    }

    /**
     * Get the payment method title.
     */
    public function getTitle(): string
    {
        return $this->getConfigData('title') ?: trans('zip::app.title');
    }

    /**
     * Get the payment method description.
     */
    public function getDescription(): string
    {
        return $this->getConfigData('description') ?: trans('zip::app.description');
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

        return 'data:image/svg+xml;base64,'.base64_encode(file_get_contents(__DIR__.'/../Resources/assets/images/zip.svg'));
    }

    /**
     * Check a total against the minimum and maximum set in the admin, where a blank limit allows any total.
     */
    protected function isWithinLimits(float $total): bool
    {
        $minimum = $this->getConfigData('minimum_order');

        $maximum = $this->getConfigData('maximum_order');

        if (
            is_numeric($minimum)
            && $total < (float) $minimum
        ) {
            return false;
        }

        return ! is_numeric($maximum)
            || $total <= (float) $maximum;
    }
}
