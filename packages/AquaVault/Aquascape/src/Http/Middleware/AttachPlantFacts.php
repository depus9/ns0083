<?php

namespace AquaVault\Aquascape\Http\Middleware;

use AquaVault\Aquascape\Support\PlantFacts;
use AquaVault\Theme\Http\Middleware\AttachProductFacts;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AttachPlantFacts
{
    /**
     * Create a new middleware instance.
     */
    public function __construct(protected PlantFacts $plantFacts) {}

    /**
     * Add the card and plant facts to a product listing answered while this theme is active.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            ! $request->routeIs(AttachProductFacts::ROUTES)
            || ! $response instanceof JsonResponse
            || ! $response->isSuccessful()
            || ! $this->plantFacts->isThemeActive()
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

        $payload['data'] = $this->plantFacts->attach($payload['data']);

        return $response->setData($payload);
    }
}
