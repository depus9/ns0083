<?php

namespace AquaVault\Theme\Support;

class StoreDetails
{
    /**
     * Social networks the footer can link to, in the order it shows them.
     */
    public const SOCIAL_NETWORKS = ['facebook', 'instagram', 'youtube', 'tiktok'];

    /**
     * Payment brands the footer can show a badge for, keyed by the value stored in the settings.
     */
    public const PAYMENT_BRANDS = [
        'visa' => 'Visa',
        'mastercard' => 'Mastercard',
        'amex' => 'American Express',
        'paypal' => 'PayPal',
        'afterpay' => 'Afterpay',
        'apple_pay' => 'Apple Pay',
        'google_pay' => 'Google Pay',
    ];

    /**
     * Get the contact details the operator filled in, leaving out the blank ones.
     *
     * @return array{phone?: string, hours?: string, email?: string, location?: string}
     */
    public function contact(): array
    {
        return collect(['phone', 'hours', 'email', 'location'])
            ->mapWithKeys(fn ($field) => [$field => trim((string) core()->getConfigData('general.content.store_details.'.$field))])
            ->filter()
            ->all();
    }

    /**
     * Get the business number to print beside the copyright, when one is set.
     */
    public function abn(): ?string
    {
        $abn = trim((string) core()->getConfigData('general.content.store_details.abn'));

        return $abn !== '' ? $abn : null;
    }

    /**
     * Get the social profile links the operator set, keyed by network.
     *
     * @return array<string, string>
     */
    public function socialLinks(): array
    {
        return collect(self::SOCIAL_NETWORKS)
            ->mapWithKeys(fn ($network) => [$network => trim((string) core()->getConfigData('general.content.social_links.'.$network))])
            ->filter(fn ($url) => str_starts_with($url, 'https://'))
            ->all();
    }

    /**
     * Get the payment brands the operator ticked, as value and label pairs in a fixed order.
     *
     * @return array<string, string>
     */
    public function paymentBrands(): array
    {
        $chosen = array_filter(explode(',', (string) core()->getConfigData('general.content.payment_badges.brands')));

        return array_intersect_key(self::PAYMENT_BRANDS, array_flip($chosen));
    }
}
