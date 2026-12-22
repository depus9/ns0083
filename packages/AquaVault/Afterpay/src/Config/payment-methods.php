<?php

use AquaVault\Afterpay\Payment\Afterpay;

return [
    'afterpay' => [
        'class' => Afterpay::class,
        'code' => 'afterpay',
        'title' => 'Afterpay',
        'description' => 'Pay in 4 interest-free instalments',
        'active' => false,
        'sandbox' => true,
        'sort' => 5,
    ],
];
