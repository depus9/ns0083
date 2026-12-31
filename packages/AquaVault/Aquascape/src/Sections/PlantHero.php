<?php

namespace AquaVault\Aquascape\Sections;

use Webkul\Theme\Sections\SectionType;
use Webkul\Theme\SectionSchema;

class PlantHero extends SectionType
{
    /**
     * Code the section is stored under.
     */
    public const CODE = 'aquascape_hero';

    /**
     * Colour behind a slide that names none.
     */
    public const DEFAULT_COLOR = '#cfe4d6';

    /**
     * Code the section is stored under.
     */
    protected string $code = self::CODE;

    /**
     * Translation key of the name the editor shows.
     */
    protected ?string $title = 'aquascape::app.sections.hero.title';

    /**
     * Icon class drawn on the type's tile in the editor.
     */
    protected string $icon = 'icon-image';

    /**
     * Headline and button beside a set of plants the shopper can flick through and buy.
     */
    public function getFields(): array
    {
        return [
            ['key' => 'heading', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('heading')],
            ['key' => 'text', 'type' => SectionSchema::TEXTAREA, 'label' => $this->fieldLabel('text')],
            ['key' => 'button_label', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('button-label')],
            ['key' => 'button_link', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('button-link')],
            [
                'key' => 'slides',
                'type' => SectionSchema::REPEATER,
                'label' => $this->fieldLabel('slides'),
                'add_label' => $this->fieldLabel('add-item'),
                'max' => 8,
                'fields' => [
                    ['key' => 'sku', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('sku')],
                    ['key' => 'note', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('note')],
                    ['key' => 'image', 'type' => SectionSchema::IMAGE, 'label' => $this->fieldLabel('image')],
                    ['key' => 'color', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('color')],
                ],
            ],
        ];
    }

    /**
     * Clear a button link whose scheme could run script, and any slide colour that is not a hex code.
     */
    public function sanitize(array $options): array
    {
        if (isset($options['button_link'])) {
            $options['button_link'] = $this->sanitizeUrl($options['button_link']);
        }

        foreach ($options['slides'] ?? [] as $index => $slide) {
            if (! preg_match('/^#[0-9a-f]{6}$/i', (string) ($slide['color'] ?? ''))) {
                $options['slides'][$index]['color'] = self::DEFAULT_COLOR;
            }
        }

        return $options;
    }

    /**
     * Get the translated label of an editor field.
     */
    protected function fieldLabel(string $key): string
    {
        return trans('aquascape::app.sections.fields.'.$key);
    }
}
