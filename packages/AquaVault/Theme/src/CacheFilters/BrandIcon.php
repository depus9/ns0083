<?php

namespace AquaVault\Theme\CacheFilters;

use Illuminate\Image\Image;

class BrandIcon
{
    /**
     * The edge of the square icon, the size iOS asks for its home screen and large enough for any tab.
     */
    public const SIZE = 180;

    /**
     * Fit the uploaded favicon into a small transparent square PNG.
     */
    public function applyFilter(Image $image): Image
    {
        return $image->contain(self::SIZE, self::SIZE)->toPng();
    }
}
