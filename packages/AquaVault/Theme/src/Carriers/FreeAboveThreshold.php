<?php

namespace AquaVault\Theme\Carriers;

use Webkul\Checkout\Facades\Cart;
use Webkul\Shipping\Carriers\Free;

class FreeAboveThreshold extends Free
{
    /**
     * Configuration path of the order subtotal from which free delivery is offered.
     */
    public const THRESHOLD_CONFIG = 'sales.carriers.free.free_above';

    /**
     * Get the order subtotal from which free delivery is offered, or null when every order qualifies.
     */
    public static function threshold(): ?float
    {
        $threshold = core()->getConfigData(self::THRESHOLD_CONFIG);

        return is_numeric($threshold) && $threshold > 0 ? (float) $threshold : null;
    }

    /**
     * Offer free delivery only while it is enabled and the cart's subtotal reaches the threshold, when one is set.
     */
    public function isAvailable()
    {
        if (! parent::isAvailable()) {
            return false;
        }

        $threshold = self::threshold();

        if (is_null($threshold)) {
            return true;
        }

        return (float) Cart::getCart()?->base_sub_total >= $threshold;
    }
}
