<?php

namespace AquaVault\ZipPay\Tests;

use Tests\TestCase;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\Payment\Tests\Concerns\ProvidePaymentHelpers;

class ZipPayTestCase extends TestCase
{
    use AdminTestBench, ProvidePaymentHelpers;
}
