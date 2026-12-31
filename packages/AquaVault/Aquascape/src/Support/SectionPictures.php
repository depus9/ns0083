<?php

namespace AquaVault\Aquascape\Support;

class SectionPictures
{
    /**
     * The theme's own pictures for each section, in the order the starter content lists its items.
     */
    public const OWN = [
        'places' => ['scenes/foreground', 'scenes/midground', 'scenes/background', 'scenes/floating'],
        'builder' => ['tank/soil', 'tank/stone', 'tank/wood', 'tank/plants', 'tank/life'],
        'styles' => ['scenes/nature', 'scenes/dutch', 'scenes/iwagumi', 'scenes/nano', 'scenes/low-tech', 'scenes/high-tech'],
    ];

    /**
     * Get the url of an item's uploaded picture, or the theme's own picture for its place in the section.
     */
    public function url(string $section, int $index, ?string $uploaded): string
    {
        if (filled($uploaded)) {
            return bagisto_theme_storage()->url($uploaded);
        }

        $own = self::OWN[$section];

        return bagisto_asset('images/'.$own[$index % count($own)].'.webp');
    }
}
