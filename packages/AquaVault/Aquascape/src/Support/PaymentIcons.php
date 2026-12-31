<?php

namespace AquaVault\Aquascape\Support;

use AquaVault\Theme\Support\StoreDetails;

class PaymentIcons
{
    /**
     * What a customer can pay with through each payment method, keyed by the method's code.
     */
    protected const METHODS = [
        'stripe' => ['visa', 'mastercard', 'amex'],
        'paypal_smart_button' => ['paypal'],
        'paypal_standard' => ['paypal'],
        'afterpay' => ['afterpay'],
        'zip' => ['zip'],
    ];

    /**
     * The setting that holds the merchant's own account for each payment method.
     */
    protected const ACCOUNTS = [
        'stripe' => 'api_key',
        'paypal_smart_button' => 'client_id',
        'paypal_standard' => 'business_account',
        'afterpay' => 'merchant_id',
        'zip' => 'api_key',
    ];

    /**
     * Create a new instance.
     */
    public function __construct(protected StoreDetails $storeDetails) {}

    /**
     * Get the brands ticked in the settings, or those of the payment methods ready to use when none are.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        $chosen = $this->storeDetails->paymentBrands();

        if ($chosen) {
            return $chosen;
        }

        return collect(self::METHODS)
            ->filter(fn ($brands, $method) => $this->isReady($method))
            ->flatten()
            ->unique()
            ->mapWithKeys(fn ($brand) => [$brand => StoreDetails::PAYMENT_BRANDS[$brand] ?? 'Zip'])
            ->all();
    }

    /**
     * Tell whether a payment method is switched on with an account other than the sample one Bagisto ships.
     */
    protected function isReady(string $method): bool
    {
        $settings = 'sales.payment_methods.'.$method.'.';

        $field = $method === 'stripe' && core()->getConfigData($settings.'sandbox')
            ? 'api_test_key'
            : self::ACCOUNTS[$method];

        $account = core()->getConfigData($settings.$field);

        return core()->getConfigData($settings.'active')
            && filled($account)
            && $account !== config('payment_methods.'.$method.'.'.$field);
    }
}
