<?php

namespace AquaVault\Aquascape\Sections;

use Webkul\Theme\Sections\SectionType;
use Webkul\Theme\SectionSchema;

class TankBuilder extends SectionType
{
    /**
     * Code the section is stored under.
     */
    public const CODE = 'aquascape_builder';

    /**
     * Code the section is stored under.
     */
    protected string $code = self::CODE;

    /**
     * Translation key of the name the editor shows.
     */
    protected ?string $title = 'aquascape::app.sections.builder.title';

    /**
     * Icon class drawn on the type's tile in the editor.
     */
    protected string $icon = 'icon-image';

    /**
     * A tank that fills up step by step as the shopper scrolls, each step linking to what it needs.
     */
    public function getFields(): array
    {
        return [
            ['key' => 'heading', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('heading')],
            ['key' => 'text', 'type' => SectionSchema::TEXTAREA, 'label' => $this->fieldLabel('text')],
            [
                'key' => 'steps',
                'type' => SectionSchema::REPEATER,
                'label' => $this->fieldLabel('steps'),
                'add_label' => $this->fieldLabel('add-item'),
                'max' => 6,
                'fields' => [
                    ['key' => 'title', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('title')],
                    ['key' => 'text', 'type' => SectionSchema::TEXTAREA, 'label' => $this->fieldLabel('text')],
                    ['key' => 'image', 'type' => SectionSchema::IMAGE, 'label' => $this->fieldLabel('image')],
                    ['key' => 'link_label', 'type' => SectionSchema::TEXT, 'label' => $this->fieldLabel('link-label')],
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
        foreach ($options['steps'] ?? [] as $index => $item) {
            if (isset($item['link'])) {
                $options['steps'][$index]['link'] = $this->sanitizeUrl($item['link']);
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
