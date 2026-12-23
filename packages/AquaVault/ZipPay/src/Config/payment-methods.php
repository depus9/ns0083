<?php

use AquaVault\ZipPay\Payment\Zip;

return [
    'zip' => [
        'class' => Zip::class,
        'code' => 'zip',
        'title' => 'Zip',
        'description' => 'Own it now, pay later',
        'active' => false,
        'sandbox' => true,
        'sort' => 6,
    ],
];
