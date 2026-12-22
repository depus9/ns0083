<?php

return [
    'admin' => [
        'info' => 'Let customers pay in 4 interest-free instalments through Afterpay. Australian dollar orders only.',
        'merchant-id' => 'Merchant ID',
        'secret-key' => 'Secret key',
        'title' => 'Afterpay',
    ],
    'description' => 'Pay in 4 interest-free instalments',
    'response' => [
        'cancelled' => 'Your Afterpay payment was cancelled. Your cart is still here.',
        'cart-changed' => 'Your cart changed after you started paying, so no payment was taken. Please check out again.',
        'cart-not-found' => 'Your cart could not be found.',
        'cart-processed' => 'This cart has already been checked out.',
        'checkout-failed' => 'We could not start your Afterpay payment. Please try again or choose another payment method.',
        'declined' => 'Afterpay declined the payment. Please choose another payment method.',
        'invalid-token' => 'We could not find that Afterpay payment. Please try again.',
        'not-available' => 'Afterpay isn\'t available for this order. Please choose another payment method.',
        'payment-failed' => 'Your Afterpay payment could not be completed. Please try again or choose another payment method.',
        'payment-success' => 'Your Afterpay payment was successful.',
        'provide-credentials' => 'Afterpay is not available right now. Please choose another payment method.',
        'refund-pending' => 'Your Afterpay payment was taken but we couldn\'t create your order. We\'ve alerted our team and your payment will be refunded.',
        'refunded' => 'We couldn\'t complete your order, so your Afterpay payment has been refunded. Please try again.',
        'unconfirmed' => 'We couldn\'t confirm your Afterpay payment yet. Please don\'t pay again — check your Afterpay app or contact us before trying again.',
    ],
    'title' => 'Afterpay',
];
