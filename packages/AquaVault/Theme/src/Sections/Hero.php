<?php

namespace AquaVault\Theme\Sections;

use Webkul\Theme\Sections\SectionType;
use Webkul\Theme\SectionSchema;

class Hero extends SectionType
{
    /**
     * Code the section is stored under.
     */
    public const CODE = 'aquavault_hero';

    /**
     * Options that hold a link the operator enters.
     */
    public const LINK_KEYS = ['primary_button_link', 'secondary_button_link'];

    /**
     * Category shortcuts shown under the hero when the operator sets no count.
     */
    public const DEFAULT_CATEGORY_COUNT = 5;

    /**
     * Code the section is stored under.
     */
    protected string $code = self::CODE;

    /**
     * Translation key of the name the editor shows.
     */
    protected ?string $title = 'aquavault::app.sections.hero.title';

    /**
     * Icon class drawn on the type's tile in the editor.
     */
    protected string $icon = 'icon-image';

    /**
     * Headline, buttons and highlights on the left, rotating slides on the right, and category shortcuts beneath.
     */
    public function getFields(): array
    {
        return [
            ['key' => 'eyebrow', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('eyebrow')],
            ['key' => 'heading', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('heading')],
            ['key' => 'heading_highlight', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('heading-highlight')],
            ['key' => 'text', 'type' => SectionSchema::TEXTAREA, 'label' => $this->heroLabel('text')],
            ['key' => 'primary_button_label', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('primary-button-label')],
            ['key' => 'primary_button_link', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('primary-button-link')],
            ['key' => 'secondary_button_label', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('secondary-button-label')],
            ['key' => 'secondary_button_link', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('secondary-button-link')],
            [
                'key' => 'highlights',
                'type' => SectionSchema::REPEATER,
                'label' => $this->heroLabel('highlights'),
                'add_label' => $this->heroLabel('add-highlight'),
                'max' => 3,
                'fields' => [
                    ['key' => 'title', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('highlight-title')],
                    ['key' => 'text', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('highlight-text')],
                ],
            ],
            ['key' => 'category_count', 'type' => SectionSchema::NUMBER, 'label' => $this->heroLabel('category-count')],
            ['key' => 'background_image', 'type' => SectionSchema::IMAGE, 'label' => $this->heroLabel('background-image')],
            [
                'key' => 'slides',
                'type' => SectionSchema::REPEATER,
                'label' => $this->heroLabel('slides'),
                'add_label' => $this->heroLabel('add-slide'),
                'max' => 6,
                'fields' => [
                    ['key' => 'image', 'type' => SectionSchema::IMAGE, 'label' => $this->heroLabel('slide-image')],
                    ['key' => 'badge', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('slide-badge')],
                    ['key' => 'caption', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('slide-caption')],
                    ['key' => 'highlight', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('slide-highlight')],
                    ['key' => 'link', 'type' => SectionSchema::TEXT, 'label' => $this->heroLabel('slide-link')],
                ],
            ],
        ];
    }

    /**
     * Clear any button or slide link whose scheme could run script.
     */
    public function sanitize(array $options): array
    {
        foreach (self::LINK_KEYS as $key) {
            if (array_key_exists($key, $options)) {
                $options[$key] = $this->sanitizeUrl($options[$key]);
            }
        }

        if (! is_array($options['slides'] ?? null)) {
            return $options;
        }

        foreach ($options['slides'] as $index => $slide) {
            if (
                is_array($slide)
                && array_key_exists('link', $slide)
            ) {
                $options['slides'][$index]['link'] = $this->sanitizeUrl($slide['link']);
            }
        }

        return $options;
    }

    /**
     * Get the translated label of a hero editor field.
     */
    protected function heroLabel(string $key): string
    {
        return trans('aquavault::app.sections.hero.fields.'.$key);
    }
}
