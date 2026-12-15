<?php

namespace AquaVault\Theme\Tests;

use AquaVault\Theme\Database\Seeders\SectionTableSeeder;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\Core\Core as BaseCore;
use Webkul\Core\Facades\Core;
use Webkul\Core\Models\Channel;
use Webkul\Core\Tests\Concerns\CoreAssertions;
use Webkul\Product\Tests\Concerns\ProductTestBench;
use Webkul\Sales\Tests\Concerns\OrderTestBench;
use Webkul\Shop\Tests\Concerns\AuthHelpers;

class AquaVaultTestCase extends TestCase
{
    use AdminTestBench, AuthHelpers, CoreAssertions, OrderTestBench, ProductTestBench;

    /**
     * Create a channel on its own host running the AquaVault theme.
     */
    public function createAquaVaultChannel(string $theme = SectionTableSeeder::THEME_CODE, string $hostname = 'http://aquavault.test'): Channel
    {
        return Channel::factory()->create([
            'theme' => $theme,
            'hostname' => $hostname,
        ]);
    }

    /**
     * Request a page on a channel's host, resolving that host's channel afresh.
     */
    public function getOnChannel(Channel $channel, string $path = '/'): TestResponse
    {
        Core::clearResolvedInstance(BaseCore::class);

        return $this->get($channel->hostname.$path);
    }
}
