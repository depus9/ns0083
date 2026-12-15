<?php

namespace AquaVault\Theme\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Webkul\ImageCache\ImageUrlBuilder;

class BrandImages
{
    /**
     * Create a new instance.
     */
    public function __construct(protected ImageUrlBuilder $imageUrlBuilder) {}

    /**
     * Get the channel logo resized for a display width, with the height its proportions give at that width.
     *
     * @return array{url: string, width: int, height: ?int}
     */
    public function logo(int $width): array
    {
        $path = core()->getCurrentChannel()?->logo;

        if (! $path) {
            return ['url' => bagisto_asset('images/logo.svg'), 'width' => $width, 'height' => null];
        }

        $ratio = $this->aspectRatio($path);

        return [
            'url' => $this->imageUrlBuilder->url($path, 'brand-logo') ?? Storage::url($path),
            'width' => $width,
            'height' => $ratio ? (int) round($width / $ratio) : null,
        ];
    }

    /**
     * Get the channel favicon as a small square PNG, or the theme's own icon when none is uploaded.
     */
    public function iconUrl(): string
    {
        $path = core()->getCurrentChannel()?->favicon;

        if (! $path) {
            return bagisto_asset('images/favicon.ico');
        }

        return $this->imageUrlBuilder->url($path, 'brand-icon') ?? Storage::url($path);
    }

    /**
     * Get a stored image's width over its height, remembered until the file changes, or null when unreadable.
     */
    protected function aspectRatio(string $path): ?float
    {
        try {
            $key = 'aquavault.brand-image-ratio.'.md5($path.'|'.Storage::lastModified($path));

            return Cache::rememberForever($key, function () use ($path) {
                $size = getimagesizefromstring((string) Storage::get($path));

                return $size && $size[1] > 0 ? $size[0] / $size[1] : null;
            });
        } catch (Throwable) {
            return null;
        }
    }
}
