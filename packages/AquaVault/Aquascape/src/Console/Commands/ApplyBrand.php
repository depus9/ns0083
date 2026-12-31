<?php

namespace AquaVault\Aquascape\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Prettus\Repository\Events\RepositoryEntityUpdated;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Core\Contracts\Channel;
use Webkul\Core\Repositories\ChannelRepository;

class ApplyBrand extends Command
{
    /**
     * File on the local disk that remembers the brand the shop had before, so it can be brought back.
     */
    public const RECORD = 'aquascape/previous-brand.json';

    /**
     * The name the shop trades under.
     */
    public const NAME = 'Tankleaf';

    /**
     * Folder of the logo and icon that ship with the theme.
     */
    protected const IMAGES = __DIR__.'/../../Resources/brand';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'aquascape:brand
        {--apply : Change the shop instead of only showing what would change}
        {--undo : Bring back the name, logo and icon the shop had before}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Give the shop the Tankleaf name, logo and browser icon, keeping the old ones';

    /**
     * Create a new command instance.
     */
    public function __construct(protected ChannelRepository $channelRepository)
    {
        parent::__construct();
    }

    /**
     * Put the brand on the shop's default channel, or bring back the one before it.
     */
    public function handle(): int
    {
        $channel = $this->channelRepository->find(core()->getDefaultChannel()->id);

        if ($this->option('undo')) {
            return $this->restore($channel);
        }

        $this->line(trans('aquascape::app.commands.brand-now', ['name' => $channel->name]));

        $this->line(trans('aquascape::app.commands.brand-title', ['title' => $channel->home_seo['meta_title'] ?? '']));

        if (! $this->option('apply')) {
            $this->comment(trans('aquascape::app.commands.preview'));

            return self::SUCCESS;
        }

        if (! Storage::disk('local')->exists(self::RECORD)) {
            Storage::disk('local')->put(self::RECORD, json_encode($this->brandOf($channel)));
        }

        $this->save($channel, [
            'logo' => $this->store($channel, 'logo'),
            'favicon' => $this->store($channel, 'icon'),
            'translations' => $channel->translations
                ->mapWithKeys(fn ($translation) => [$translation->locale => ['name' => self::NAME, 'logo_alt' => self::NAME]])
                ->all(),
        ]);

        $this->info(trans('aquascape::app.commands.brand-applied', ['name' => self::NAME]));

        return self::SUCCESS;
    }

    /**
     * Bring back the brand from before, then forget it.
     */
    protected function restore(Channel $channel): int
    {
        $previous = json_decode((string) Storage::disk('local')->get(self::RECORD), true);

        if (! $previous) {
            $this->info(trans('aquascape::app.commands.no-previous-brand'));

            return self::SUCCESS;
        }

        $this->save($channel, $previous);

        Storage::disk('local')->delete(self::RECORD);

        $this->info(trans('aquascape::app.commands.brand-restored', ['name' => $channel->name]));

        return self::SUCCESS;
    }

    /**
     * Get the name and images a channel has now.
     *
     * @return array{logo: ?string, favicon: ?string, translations: array<string, array{name: ?string, logo_alt: ?string}>}
     */
    protected function brandOf(Channel $channel): array
    {
        return [
            'logo' => $channel->logo,
            'favicon' => $channel->favicon,
            'translations' => $channel->translations
                ->mapWithKeys(fn ($translation) => [$translation->locale => $translation->only(['name', 'logo_alt'])])
                ->all(),
        ];
    }

    /**
     * Copy one of the theme's brand images beside the channel's own, leaving those in place.
     */
    protected function store(Channel $channel, string $image): string
    {
        $path = 'channels/'.$channel->id.'/tankleaf-'.$image.'.png';

        Storage::put($path, file_get_contents(self::IMAGES.'/'.$image.'.png'));

        return $path;
    }

    /**
     * Save a brand on a channel, telling the store so its cached channel and pages follow.
     *
     * @param  array{logo: ?string, favicon: ?string, translations: array<string, array{name: ?string, logo_alt: ?string}>}  $brand
     */
    protected function save(Channel $channel, array $brand): void
    {
        $channel->logo = $brand['logo'];

        $channel->favicon = $brand['favicon'];

        foreach ($brand['translations'] as $locale => $values) {
            $channel->translate($locale)?->fill(['name' => $values['name']])->setAttribute('logo_alt', $values['logo_alt']);
        }

        $channel->save();

        Event::dispatch(new RepositoryEntityUpdated($this->channelRepository, $channel));

        Event::dispatch('core.channel.update.after', $channel);

        ResponseCache::clear();
    }
}
