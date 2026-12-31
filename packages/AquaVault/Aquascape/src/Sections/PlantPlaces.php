<?php

namespace AquaVault\Aquascape\Sections;

use Webkul\Theme\Sections\SectionType;
use Webkul\Theme\SectionSchema;

class PlantPlaces extends SectionType
{
    /**
     * Code the section is stored under.
     */
    public const CODE = 'aquascape_places';

    /**
     * Code the section is stored under.
     */
    protected string $code = self::CODE;

    /**
     * Translation key of the name the editor shows.
     */
    protected ?string $title = 'aquascape::app.sections.places.title';

    /**
     * Icon class drawn on the type's tile in the editor.
     */
    protected string $icon = 'icon-image';

    /**
     * A picture for each place in the tank, linking to the plants that grow there.
     */
    public function getFields(): array
    {
        return [
            ['key' => 'heading', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('heading')],
            ['key' => 'text', 'type' => SectionSchema::TEXTAREA, 'label' => $this->fieldLabel('text')],
            [
                'key' => 'places',
                'type' => SectionSchema::REPEATER,
                'label' => $this->fieldLabel('places'),
                'add_label' => $this->fieldLabel('add-item'),
                'max' => 6,
                'fields' => [
                    ['key' => 'title', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('title')],
                    ['key' => 'text', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('text')],
                    ['key' => 'image', 'type' => SectionSchema::IMAGE, 'label' => $this->fieldLabel('image')],
                    ['key' => 'link', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('link')],
                ],
            ],
        ];
    }

    /**
     * Clear any link whose scheme could run script.
     */
    public function sanitize(array $options): array
    {
        foreach ($options['places'] ?? [] as $index => $item) {
            if (isset($item['link'])) {
                $options['places'][$index]['link'] = $this->sanitizeUrl($item['link']);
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
