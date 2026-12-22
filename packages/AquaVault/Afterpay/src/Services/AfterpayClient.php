<?php

namespace AquaVault\Afterpay\Services;

use AquaVault\Afterpay\Exceptions\AfterpayRejectedException;
use AquaVault\Afterpay\Exceptions\AfterpayUnavailableException;
use AquaVault\Afterpay\Payment\Afterpay;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartAddress;

class AfterpayClient
{
    /**
     * Sandbox API host.
     */
    public const SANDBOX_HOST = 'https://global-api-sandbox.afterpay.com';

    /**
     * Production API host.
     */
    public const PRODUCTION_HOST = 'https://global-api.afterpay.com';

    /**
     * Currency every amount is sent in.
     */
    public const CURRENCY = 'AUD';

    /**
     * Seconds the order limits stay cached.
     */
    public const LIMITS_TTL = 86400;

    /**
     * Seconds a failed limits lookup is remembered, so checkout does not wait on Afterpay at every step.
     */
    public const LIMITS_FAILURE_TTL = 600;

    /**
     * Create a new client instance.
     */
    public function __construct(protected Afterpay $afterpay) {}

    /**
     * Create a checkout and return its token, expiry and hosted page URL.
     *
     * @return array{token: string, expires: string, redirectCheckoutUrl: string}
     */
    public function createCheckout(Cart $cart): array
    {
        return $this->send('post', '/v2/checkouts', $this->buildCheckoutPayload($cart));
    }

    /**
     * Capture the full payment for an approved checkout token.
     *
     * @return array<string, mixed>
     */
    public function capture(string $token): array
    {
        return $this->send('post', '/v2/payments/capture', ['token' => $token]);
    }

    /**
     * Refund a captured Afterpay order.
     *
     * @return array<string, mixed>
     */
    public function refund(string $orderId, string $amount, string $requestId, string $merchantReference): array
    {
        return $this->send('post', '/v2/payments/'.$orderId.'/refund', [
            'requestId' => $requestId,
            'merchantReference' => $merchantReference,
            'amount' => $this->money($amount),
        ]);
    }

    /**
     * Read the order limits, or null when Afterpay cannot be reached.
     *
     * @return array{minimum: ?float, maximum: float}|null
     */
    public function limits(): ?array
    {
        $key = 'afterpay.limits.'.($this->isSandbox() ? 'sandbox' : 'live').'.'.$this->afterpay->getConfigData('merchant_id');

        $cached = Cache::get($key);

        if ($cached === false) {
            return null;
        }

        if ($cached !== null) {
            return $cached;
        }

        try {
            $configuration = $this->handle($this->limitsRequest()->get('/v2/configuration'));
        } catch (Throwable) {
            $configuration = [];
        }

        if (! isset($configuration['maximumAmount']['amount'])) {
            Cache::put($key, false, self::LIMITS_FAILURE_TTL);

            return null;
        }

        $limits = [
            'minimum' => isset($configuration['minimumAmount']['amount'])
                ? (float) $configuration['minimumAmount']['amount']
                : null,
            'maximum' => (float) $configuration['maximumAmount']['amount'],
        ];

        Cache::put($key, $limits, self::LIMITS_TTL);

        return $limits;
    }

    /**
     * Send a request to Afterpay and return the decoded body.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function send(string $method, string $path, array $payload = []): array
    {
        try {
            $response = $this->request()->{$method}($path, $payload);
        } catch (ConnectionException $exception) {
            throw new AfterpayUnavailableException($exception->getMessage(), 0, $exception);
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
        if ($response->serverError()) {
            throw new AfterpayUnavailableException('Afterpay is unavailable ('.$response->status().').');
        }

        if ($response->clientError()) {
            throw new AfterpayRejectedException(
                (string) ($response->json('message') ?? 'Afterpay rejected the request.'),
                (string) ($response->json('errorCode') ?? ''),
            );
        }

        return $response->json() ?? [];
    }

    /**
     * Build the HTTP request for the configured host and credentials.
     */
    protected function request(): PendingRequest
    {
        return Http::baseUrl($this->isSandbox() ? self::SANDBOX_HOST : self::PRODUCTION_HOST)
            ->withBasicAuth(
                (string) $this->afterpay->getConfigData('merchant_id'),
                (string) $this->afterpay->getConfigData('secret_key'),
            )
            ->withUserAgent($this->userAgent())
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(70);
    }

    /**
     * Build the request for the limits lookup, which gives up quickly because checkout pages wait on it.
     */
    protected function limitsRequest(): PendingRequest
    {
        return $this->request()
            ->connectTimeout(3)
            ->timeout(5);
    }

    /**
     * Build the user agent that names the plugin and the merchant.
     */
    protected function userAgent(): string
    {
        return 'AquaVaultAfterpay/1.0.0 (Bagisto/'.core()->version().'; PHP/'.PHP_VERSION.'; '.$this->afterpay->getConfigData('merchant_id').') '.config('app.url');
    }

    /**
     * Determine whether the sandbox host is in use.
     */
    protected function isSandbox(): bool
    {
        return (bool) $this->afterpay->getConfigData('sandbox');
    }

    /**
     * Build the checkout payload for a cart.
     *
     * @return array<string, mixed>
     */
    protected function buildCheckoutPayload(Cart $cart): array
    {
        $payload = [
            'amount' => $this->money($cart->base_grand_total),
            'consumer' => [
                'givenNames' => $cart->customer_first_name,
                'surname' => $cart->customer_last_name,
                'email' => $cart->customer_email,
            ],
            'billing' => $this->contact($cart->billing_address),
            'merchant' => [
                'redirectConfirmUrl' => route('afterpay.confirm'),
                'redirectCancelUrl' => route('afterpay.cancel'),
            ],
            'merchantReference' => (string) $cart->id,
            'items' => $cart->items->map(fn ($item) => [
                'name' => $item->name,
                'sku' => $item->sku,
                'quantity' => (int) $item->quantity,
                'price' => $this->money($item->base_price),
            ])->all(),
            'shippingAmount' => $this->money($cart->base_shipping_amount),
            'taxAmount' => $this->money($cart->base_tax_total),
        ];

        if ($cart->shipping_address) {
            $payload['shipping'] = $this->contact($cart->shipping_address);
        }

        if ((float) $cart->base_discount_amount > 0) {
            $payload['discounts'] = [[
                'displayName' => 'Discount',
                'amount' => $this->money($cart->base_discount_amount),
            ]];
        }

        return $payload;
    }

    /**
     * Map a cart address to an Afterpay contact.
     *
     * @return array<string, string>
     */
    protected function contact(?CartAddress $address): array
    {
        if (! $address) {
            return [];
        }

        $lines = preg_split('/\R/', (string) $address->address) ?: [];

        return array_filter([
            'name' => trim($address->first_name.' '.$address->last_name),
            'line1' => (string) ($lines[0] ?? ''),
            'line2' => implode(', ', array_slice($lines, 1)),
            'area1' => (string) $address->city,
            'region' => (string) $address->state,
            'postcode' => (string) $address->postcode,
            'countryCode' => (string) $address->country,
            'phoneNumber' => (string) $address->phone,
        ], fn (string $value) => $value !== '');
    }

    /**
     * Build an Afterpay Money object.
     *
     * @return array{amount: string, currency: string}
     */
    protected function money(float|int|string|null $value): array
    {
        return [
            'amount' => number_format((float) $value, 2, '.', ''),
            'currency' => self::CURRENCY,
        ];
    }
}
