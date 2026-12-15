<?php

namespace AquaVault\Theme\Support;

use Illuminate\Support\Collection;
use Webkul\Category\Contracts\Category;
use Webkul\Category\Repositories\CategoryRepository;

class CategoryChips
{
    /**
     * Create a new instance.
     */
    public function __construct(protected CategoryRepository $categoryRepository) {}

    /**
     * Get the visible sub-categories of a category, or its siblings when it has none below the root.
     *
     * @return Collection<int, Category>
     */
    public function for(Category $category): Collection
    {
        $children = $this->categoryRepository->getVisibleCategoryTree($category->id);

        if ($children->isNotEmpty()) {
            return $children->values();
        }

        if (! $category->parent?->parent_id) {
            return collect();
        }

        return $this->categoryRepository->getVisibleCategoryTree($category->parent_id)->values();
    }
}
