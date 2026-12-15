<?php

namespace AquaVault\Theme\Sections;

use Webkul\Theme\Sections\FooterLinks as BaseFooterLinks;
use Webkul\Theme\SectionSchema;

class FooterLinks extends BaseFooterLinks
{
    /**
     * Most columns of links the footer lays out beside the shop and contact columns.
     */
    protected ?int $maxColumns = 3;

    /**
     * Columns of links, each under a heading the operator names.
     */
    public function getFields(): array
    {
        $fields = parent::getFields();

        array_unshift($fields[0]['fields'], [
            'key' => 'heading',
            'type' => SectionSchema::TEXT,
            'label' => trans('aquavault::app.sections.footer.heading'),
        ]);

        return $fields;
    }

    /**
     * Read the numbered `column_N` and `heading_N` keys as a list of headed columns.
     */
    public function prepareForEditor(array $options): array
    {
        if (array_key_exists('columns', $options)) {
            return $options;
        }

        return ['columns' => $this->columns($options, false)];
    }

    /**
     * Write the edited columns back as numbered `column_N` links and `heading_N` titles, leaving out
     * blank links and the columns they leave empty.
     */
    public function prepareForStorage(array $options): array
    {
        if (! array_key_exists('columns', $options)) {
            return $options;
        }

        return collect((array) $options['columns'])
            ->map(fn ($column) => [
                'heading' => trim((string) ($column['heading'] ?? '')),
                'links' => collect((array) ($column['links'] ?? []))
                    ->filter(fn ($link) => $this->isFilledLink($link))
                    ->values()
                    ->all(),
            ])
            ->filter(fn ($column) => filled($column['links']))
            ->values()
            ->take($this->maxColumns)
            ->flatMap(fn ($column, $index) => [
                'heading_'.($index + 1) => $column['heading'],
                'column_'.($index + 1) => $column['links'],
            ])
            ->all();
    }

    /**
     * Get the stored columns in order, each with its heading and links, keeping only titled links unless told otherwise.
     *
     * @return array<int, array{heading: string, links: array}>
     */
    public function columns(array $options, bool $onlyTitled = true): array
    {
        return collect($this->storedColumns($options))
            ->map(fn ($links, $key) => [
                'heading' => (string) ($options['heading_'.substr($key, strlen('column_'))] ?? ''),
                'links' => collect((array) $links)
                    ->when($onlyTitled, fn ($links) => $links->filter(fn ($link) => filled($link['title'] ?? null)))
                    ->values()
                    ->all(),
            ])
            ->when($onlyTitled, fn ($columns) => $columns->filter(fn ($column) => filled($column['links'])))
            ->values()
            ->all();
    }
}
