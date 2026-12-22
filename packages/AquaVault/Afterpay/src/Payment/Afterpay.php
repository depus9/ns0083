<?php

namespace AquaVault\Afterpay\Payment;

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
        return '';
    }
}
