<?php

use AquaVault\Afterpay\Http\Controllers\AfterpayController;
use Illuminate\Support\Facades\Route;

Route::controller(AfterpayController::class)
    ->middleware(['web', 'cart.buy_now'])
    ->prefix('afterpay')
    ->group(function () {
        Route::get('redirect', 'redirect')->name('afterpay.redirect');

        Route::get('confirm', 'confirm')->name('afterpay.confirm');

        Route::get('cancel', 'cancel')->name('afterpay.cancel');
    });
