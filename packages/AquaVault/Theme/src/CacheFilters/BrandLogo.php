<?php

namespace AquaVault\Theme\CacheFilters;

use Illuminate\Image\Image;

class BrandLogo
{
    /**
     * The width the logo is cut to, twice the widest place it is shown so it stays sharp on dense screens.
     */
    public const WIDTH = 320;

    /**
     * Scale the uploaded logo down to the width it is shown at and encode it as WebP.
     */
    public function applyFilter(Image $image): Image
    {
        return $image->scale(width: self::WIDTH)->optimize('webp', 85);
    }
}
