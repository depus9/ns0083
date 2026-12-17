<?php

namespace AquaVault\Theme\DataGrids\Admin;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Storage;
use Webkul\Admin\DataGrids\Catalog\CategoryDataGrid as BaseCategoryDataGrid;

class CategoryDataGrid extends BaseCategoryDataGrid
{
    /**
     * Bagisto's category query, with each category's logo path added.
     *
     * @return Builder
     */
    public function prepareQueryBuilder()
    {
        return parent::prepareQueryBuilder()
            ->addSelect('categories.logo_path')
            ->groupBy('categories.logo_path');
    }

    /**
     * Bagisto's columns with a logo thumbnail first and the ID column hidden.
     *
     * @return void
     */
    public function prepareColumns()
    {
        parent::prepareColumns();

        $this->addColumn([
            'index' => 'logo_path',
            'label' => trans('aquavault::app.admin.categories.datagrid.image'),
            'type' => 'string',
            'exportable' => false,
            'closure' => fn ($row) => $this->renderThumbnail($row->logo_path),
        ]);

        $columns = $this->getColumns();

        $imageColumn = array_pop($columns);

        foreach ($columns as $column) {
            if ($column->getIndex() === 'category_id') {
                $column->setVisibility(false);
            }
        }

        $this->setColumns([$imageColumn, ...$columns]);
    }

    /**
     * The thumbnail markup for a logo path, or a blank placeholder when there is none.
     */
    protected function renderThumbnail(?string $logoPath): string
    {
        if (! $logoPath) {
            return '<span class="block h-10 w-10 rounded-md border border-dashed border-gray-300 bg-gray-100 dark:border-gray-700 dark:bg-gray-800"></span>';
        }

        return '<img src="'.e(Storage::url($logoPath)).'" alt="" class="h-10 w-10 rounded-md border border-gray-200 object-cover dark:border-gray-700" loading="lazy">';
    }
}
