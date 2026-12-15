<?php

namespace AquaVault\Theme\Http\Middleware;

use AquaVault\Theme\Support\ProductFacts;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AttachProductFacts
{
    /**
     * The shop api routes that answer with a list of product cards.
     */
    public const ROUTES = [
        'shop.api.products.index',
        'shop.api.products.related.index',
        'shop.api.products.up_sell.index',
    ];

    /**
     * Create a new middleware instance.
     */
    public function __construct(protected ProductFacts $productFacts) {}

    /**
     * Add the card facts to a product listing answered while this theme is active.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            ! $request->routeIs(self::ROUTES)
            || ! $response instanceof JsonResponse
            || ! $response->isSuccessful()
            || themes()->current()?->code !== 'aquavault'
        ) {
            return $response;
        }

        $payload = $response->getData(true);

        if (
            ! is_array($payload['data'] ?? null)
            || ! array_is_list($payload['data'])
        ) {
            return $response;
        }

        $payload['data'] = $this->productFacts->attach($payload['data']);

        return $response->setData($payload);
    }
}
