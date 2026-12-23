<?php

use AquaVault\ZipPay\Http\Controllers\ZipController;
use Illuminate\Support\Facades\Route;

Route::controller(ZipController::class)
    ->middleware(['web', 'cart.buy_now'])
    ->prefix('zip')
    ->group(function () {
        Route::get('redirect', 'redirect')->name('zip.redirect');

        Route::get('return', 'return')->name('zip.return');
    });
