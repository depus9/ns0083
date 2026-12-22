<?php

namespace AquaVault\Afterpay\Tests;

use Tests\TestCase;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\Payment\Tests\Concerns\ProvidePaymentHelpers;

class AfterpayTestCase extends TestCase
{
    use AdminTestBench, ProvidePaymentHelpers;
}
