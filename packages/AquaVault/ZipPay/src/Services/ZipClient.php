<?php

namespace AquaVault\ZipPay\Services;

use AquaVault\ZipPay\Exceptions\ZipRejectedException;
use AquaVault\ZipPay\Exceptions\ZipUnavailableException;
use AquaVault\ZipPay\Payment\Zip;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Webkul\Checkout\Contracts\Cart;
use Webkul\Checkout\Models\CartAddress;

class ZipClient
{
    /**
     * Sandbox API base URL.
     */
    public const SANDBOX_HOST = 'https://sand.merchant-api.com/merchant';

    /**
     * Production API base URL.
     */
    public const PRODUCTION_HOST = 'https://merchant-api.com/merchant';

    /**
     * API version sent on every request.
     */
    public const API_VERSION = '2021-08-25';

    /**
     * Currency every amount is sent in.
     */
    public const CURRENCY = 'AUD';

    /**
     * Seconds to wait before each attempt and the timeout of that attempt, as Zip recommends for transactional calls.
     */
    public const RETRY_SCHEDULE = [[0, 20], [10, 10], [5, 5], [5, 5]];

    /**
     * Create a new client instance.
     */
    public function __construct(protected Zip $zip) {}

    /**
     * Derive the idempotency key for one purpose on one checkout, so every retry and return reuses it.
     */
    public static function idempotencyKey(string $purpose, string $checkoutId): string
    {
        $hash = hash('sha256', $purpose.':'.$checkoutId);

        return implode('-', [
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 12, 4),
            substr($hash, 16, 4),
            substr($hash, 20, 12),
        ]);
    }

    /**
     * Create a checkout and return its id and hosted page URI.
     *
     * @return array<string, mixed>
     */
    public function createCheckout(Cart $cart): array
    {
        return $this->send('/checkouts', $this->buildCheckoutPayload($cart), 30);
    }

    /**
     * Charge and capture the amount the customer approved on a checkout.
     *
     * @return array<string, mixed>
     */
    public function charge(string $checkoutId, float|int|string $amount, string $reference): array
    {
        return $this->sendWithRetries('/charges', [
            'authority' => [
                'type' => 'checkout_id',
                'value' => $checkoutId,
            ],
            'reference' => $reference,
            'amount' => $this->money($amount),
            'currency' => self::CURRENCY,
            'capture' => true,
        ], self::idempotencyKey('charge', $checkoutId));
    }

    /**
     * Refund a captured charge.
     *
     * @return array<string, mixed>
     */
    public function refund(string $chargeId, float|int|string $amount, string $reference, string $idempotencyKey): array
    {
        return $this->sendWithRetries('/refunds', [
            'charge_id' => $chargeId,
            'reference' => $reference,
            'reason' => 'Order could not be completed',
            'amount' => $this->money($amount),
        ], $idempotencyKey);
    }

    /**
     * Send a transactional request, retrying an unanswered one with the same idempotency key.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function sendWithRetries(string $path, array $payload, string $idempotencyKey): array
    {
        $failure = null;

        foreach (self::RETRY_SCHEDULE as [$wait, $timeout]) {
            if ($wait > 0) {
                Sleep::for($wait)->seconds();
            }

            try {
                return $this->send($path, $payload, $timeout, $idempotencyKey);
            } catch (ZipUnavailableException $exception) {
                $failure = $exception;
            }
        }

        throw $failure;
    }

    /**
     * Post to Zip and return the decoded body.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function send(string $path, array $payload, int $timeout, ?string $idempotencyKey = null): array
    {
        $request = $this->request($timeout);

        if ($idempotencyKey) {
            $request->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }

        try {
            $response = $request->post($path, $payload);
        } catch (ConnectionException $exception) {
            throw new ZipUnavailableException($exception->getMessage(), 0, $exception);
        }

        return $this->handle($response);
    }

    /**
     * Turn a response into its body, or throw for a failed one.
     *
     * @return array<string, mixed>
     */
    protected function handle(Response $response): array
    {
        if (
            $response->serverError()
            || in_array($response->status(), [408, 409, 429], true)
        ) {
            throw new ZipUnavailableException('Zip did not complete the request ('.$response->status().').');
        }

        if ($response->clientError()) {
            throw new ZipRejectedException(
                (string) ($response->json('message') ?? $response->json('error.message') ?? 'Zip rejected the request.'),
                (string) ($response->json('code') ?? $response->json('error.code') ?? ''),
            );
        }

        return $response->json() ?? [];
    }

    /**
     * Build the HTTP request for the configured host and API key.
     */
    protected function request(int $timeout): PendingRequest
    {
        return Http::baseUrl($this->isSandbox() ? self::SANDBOX_HOST : self::PRODUCTION_HOST)
            ->withToken((string) $this->zip->getConfigData('api_key'))
            ->withHeaders(['Zip-Version' => self::API_VERSION])
            ->acceptJson()
            ->asJson()
            ->connectTimeout(min($timeout, 10))
            ->timeout($timeout);
    }

    /**
     * Determine whether the sandbox host is in use.
     */
    protected function isSandbox(): bool
    {
        return (bool) $this->zip->getConfigData('sandbox');
    }

    /**
     * Build the checkout payload for a cart, with a reference unique to this attempt so Zip never hands back a checkout that was already charged.
     *
     * @return array<string, mixed>
     */
    protected function buildCheckoutPayload(Cart $cart): array
    {
        $shipping = $cart->shipping_address
            ? ['pickup' => false, 'address' => $this->address($cart->shipping_address)]
            : ['pickup' => true];

        return [
            'shopper' => array_filter([
                'first_name' => (string) $cart->customer_first_name,
                'last_name' => (string) $cart->customer_last_name,
                'email' => (string) $cart->customer_email,
                'phone' => preg_replace('/\D/', '', (string) $cart->billing_address?->phone),
                'billing_address' => $this->address($cart->billing_address),
            ]),
            'order' => [
                'reference' => $cart->id.'-'.Str::lower(Str::random(8)),
                'amount' => $this->money($cart->base_grand_total),
                'currency' => self::CURRENCY,
                'shipping' => $shipping,
                'items' => $this->items($cart),
            ],
            'config' => [
                'redirect_uri' => route('zip.return'),
            ],
            'metadata' => [
                'platform' => 'Bagisto',
            ],
        ];
    }

    /**
     * Build the order items, with a tax or discount line taking up any rounding so the items add up to the order amount.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function items(Cart $cart): array
    {
        $items = $cart->items->map(fn ($item) => [
            'name' => (string) $item->name,
            'amount' => $this->money($item->base_price),
            'quantity' => (int) $item->quantity,
            'type' => 'sku',
            'reference' => (string) $item->sku,
        ])->all();

        if ((float) $cart->base_shipping_amount > 0) {
            $items[] = $this->line('Shipping', $cart->base_shipping_amount, 'shipping');
        }

        if ((float) $cart->base_discount_amount > 0) {
            $items[] = $this->line('Discount', -1 * (float) $cart->base_discount_amount, 'discount');
        }

        $remainder = round($this->money($cart->base_grand_total) - collect($items)->sum(fn (array $item) => $item['amount'] * $item['quantity']), 2);

        if ($remainder > 0) {
            $items[] = $this->line('Tax', $remainder, 'tax');
        }

        if ($remainder < 0) {
            $items[] = $this->line('Rounding', $remainder, 'discount');
        }

        return $items;
    }

    /**
     * Build a single-quantity order line.
     *
     * @return array<string, mixed>
     */
    protected function line(string $name, float|int|string $amount, string $type): array
    {
        return [
            'name' => $name,
            'amount' => $this->money($amount),
            'quantity' => 1,
            'type' => $type,
        ];
    }

    /**
     * Map a cart address to a Zip address.
     *
     * @return array<string, string>
     */
    protected function address(?CartAddress $address): array
    {
        if (! $address) {
            return [];
        }

        $lines = preg_split('/\R/', (string) $address->address) ?: [];

        return array_filter([
            'line1' => (string) ($lines[0] ?? ''),
            'line2' => implode(', ', array_slice($lines, 1)),
            'city' => (string) $address->city,
            'state' => (string) $address->state,
            'postal_code' => (string) $address->postcode,
            'country' => (string) $address->country,
            'first_name' => (string) $address->first_name,
            'last_name' => (string) $address->last_name,
        ], fn (string $value) => $value !== '');
    }

    /**
     * Round an amount to cents.
     */
    protected function money(float|int|string|null $value): float
    {
        return round((float) $value, 2);
    }
}
