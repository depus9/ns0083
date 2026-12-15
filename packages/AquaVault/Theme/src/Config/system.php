<?php

use AquaVault\Theme\Support\StoreDetails;

return [
    [
        'key' => 'general.content.store_details',
        'name' => 'aquavault::app.admin.store-details.title',
        'info' => 'aquavault::app.admin.store-details.info',
        'sort' => 5,
        'fields' => [
            [
                'name' => 'phone',
                'title' => 'aquavault::app.admin.store-details.phone',
                'type' => 'text',
                'validation' => 'nullable|max:30',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'hours',
                'title' => 'aquavault::app.admin.store-details.hours',
                'info' => 'aquavault::app.admin.store-details.hours-info',
                'type' => 'text',
                'validation' => 'nullable|max:80',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'email',
                'title' => 'aquavault::app.admin.store-details.email',
                'type' => 'text',
                'validation' => 'nullable|email|max:120',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'location',
                'title' => 'aquavault::app.admin.store-details.location',
                'info' => 'aquavault::app.admin.store-details.location-info',
                'type' => 'text',
                'validation' => 'nullable|max:80',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'abn',
                'title' => 'aquavault::app.admin.store-details.abn',
                'type' => 'text',
                'validation' => 'nullable|regex:/^[0-9 ]{11,14}$/',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'general.content.social_links',
        'name' => 'aquavault::app.admin.social-links.title',
        'info' => 'aquavault::app.admin.social-links.info',
        'sort' => 6,
        'fields' => collect(StoreDetails::SOCIAL_NETWORKS)->map(fn ($network) => [
            'name' => $network,
            'title' => 'aquavault::app.admin.social-links.'.$network,
            'type' => 'text',
            'validation' => 'nullable|url:https|max:255',
            'channel_based' => true,
            'locale_based' => false,
        ])->all(),
    ], [
        'key' => 'general.content.payment_badges',
        'name' => 'aquavault::app.admin.payment-badges.title',
        'info' => 'aquavault::app.admin.payment-badges.info',
        'sort' => 7,
        'fields' => [
            [
                'name' => 'brands',
                'title' => 'aquavault::app.admin.payment-badges.brands',
                'type' => 'multiselect',
                'options' => collect(StoreDetails::PAYMENT_BRANDS)->map(fn ($label, $value) => [
                    'title' => $label,
                    'value' => $value,
                ])->values()->all(),
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ],
];
