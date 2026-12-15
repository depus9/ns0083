<?php

namespace AquaVault\Theme\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Webkul\Core\Repositories\CountryRepository;
use Webkul\Core\Repositories\CountryStateRepository;

class AustralianStatesSeeder extends Seeder
{
    /**
     * The Australian states and territories, keyed by their postal abbreviation.
     */
    public const STATES = [
        'ACT' => 'Australian Capital Territory',
        'NSW' => 'New South Wales',
        'NT' => 'Northern Territory',
        'QLD' => 'Queensland',
        'SA' => 'South Australia',
        'TAS' => 'Tasmania',
        'VIC' => 'Victoria',
        'WA' => 'Western Australia',
    ];

    /**
     * Create a new seeder instance.
     */
    public function __construct(
        protected CountryRepository $countryRepository,
        protected CountryStateRepository $countryStateRepository,
    ) {}

    /**
     * Add the Australian states once, the way the installer seeds every other country's, so addresses offer a state list.
     */
    public function run(): void
    {
        $country = $this->countryRepository->findOneByField('code', 'AU');

        if (
            ! $country
            || $this->countryStateRepository->skipCache()->findOneByField('country_code', 'AU')
        ) {
            return;
        }

        DB::table('country_states')->insert(collect(self::STATES)
            ->map(fn (string $name, string $code) => [
                'country_code' => 'AU',
                'country_id' => $country->id,
                'code' => $code,
                'default_name' => $name,
            ])
            ->values()
            ->all());
    }
}
