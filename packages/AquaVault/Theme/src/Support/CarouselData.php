<?php

namespace AquaVault\Theme\Support;

use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Enums\SearchContextEnum;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Shop\Helpers\CatalogApiCache;
use Webkul\Shop\Http\Resources\CategoryResource;
use Webkul\Shop\Http\Resources\ProductCardResource;

class CarouselData
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected CategoryRepository $categoryRepository,
        protected CatalogApiCache $catalogApiCache,
        protected ProductFacts $productFacts,
    ) {}

    /**
     * Get the product cards the listing api answers for a carousel's url, or null when the url is any other endpoint.
     *
     * @return ?array<int, array<string, mixed>>
     */
    public function products(string $src, int $limit = 8, int|string|null $excludeId = null): ?array
    {
        $params = $this->queryFor($src, 'shop.api.products.index');

        if (
            is_null($params)
            || filled($params['query'] ?? null)
        ) {
            return null;
        }

        $payload = $this->catalogApiCache->remember('products', $params, fn () => ProductCardResource::collection(
            $this->productRepository
                ->setSearchContext(SearchContextEnum::STOREFRONT)
                ->getAll(array_merge($params, [
                    'query' => '',
                    'channel_id' => core()->getCurrentChannel()->id,
                    'status' => 1,
                    'visible_individually' => 1,
                ]))
        )->response()->getData(true));

        return $this->productFacts->attach(collect($payload['data'] ?? [])
            ->reject(fn ($product) => (string) $product['id'] === (string) $excludeId)
            ->take($limit)
            ->values()
            ->all());
    }

    /**
     * Get the categories the category api answers for a carousel's url, or null when the url is any other endpoint.
     *
     * @return ?array<int, array<string, mixed>>
     */
    public function categories(string $src): ?array
    {
        $params = $this->queryFor($src, 'shop.api.categories.index');

        if (is_null($params)) {
            return null;
        }

        $payload = $this->catalogApiCache->remember('categories', $params, fn () => CategoryResource::collection(
            $this->categoryRepository->getAll(array_merge([
                'status' => 1,
                'locale' => app()->getLocale(),
            ], $params))
        )->response()->getData(true));

        return $payload['data'] ?? [];
    }

    /**
     * Get the query parameters of a url that points at a named route, or null when it points elsewhere.
     *
     * @return ?array<string, mixed>
     */
    protected function queryFor(string $src, string $routeName): ?array
    {
        if (parse_url($src, PHP_URL_PATH) !== parse_url(route($routeName), PHP_URL_PATH)) {
            return null;
        }

        parse_str((string) parse_url($src, PHP_URL_QUERY), $params);

        return $params;
    }
}
