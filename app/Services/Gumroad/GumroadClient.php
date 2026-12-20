<?php

namespace App\Services\Gumroad;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Minimal Gumroad API v2 client (https://app.gumroad.com/api). The access token
 * is only ever used server-side.
 */
class GumroadClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.gumroad.access_token'));
    }

    /**
     * Fetch one sale. Returns null when Gumroad says the sale does not exist.
     *
     * @throws GumroadApiException
     */
    public function getSale(string $saleId): ?array
    {
        $response = $this->get('sales/' . rawurlencode($saleId));

        if ($response->status() === 404 || $response->json('success') === false) {
            return null;
        }

        return $response->json('sale');
    }

    /**
     * One page of sales created after the given date (YYYY-MM-DD).
     *
     * @throws GumroadApiException
     *
     * @return array{sales: array<int, array>, next_page_key: ?string}
     */
    public function listSales(string $after, ?string $pageKey = null): array
    {
        $response = $this->get('sales', array_filter(['after' => $after, 'page_key' => $pageKey]));

        if ($response->json('success') !== true) {
            throw new GumroadApiException('Gumroad sales request failed: ' . ($response->json('message') ?? 'unknown error'));
        }

        return [
            'sales' => $response->json('sales') ?? [],
            'next_page_key' => $response->json('next_page_key'),
        ];
    }

    /**
     * @throws GumroadApiException
     *
     * @return array<int, array>
     */
    public function listProducts(): array
    {
        $response = $this->get('products');

        if ($response->json('success') !== true) {
            throw new GumroadApiException('Gumroad products request failed: ' . ($response->json('message') ?? 'unknown error'));
        }

        return $response->json('products') ?? [];
    }

    /**
     * @throws GumroadApiException
     */
    public function getUser(): array
    {
        $response = $this->get('user');

        if ($response->json('success') !== true) {
            throw new GumroadApiException('Gumroad user request failed: ' . ($response->json('message') ?? 'unknown error'));
        }

        return $response->json('user') ?? [];
    }

    /**
     * @throws GumroadApiException
     */
    private function get(string $path, array $query = []): Response
    {
        if (! $this->isConfigured()) {
            throw new GumroadApiException('GUMROAD_ACCESS_TOKEN is not configured.');
        }

        try {
            $response = Http::baseUrl(rtrim((string) config('services.gumroad.api_url'), '/'))
                ->acceptJson()
                ->timeout((int) config('services.gumroad.timeout', 10))
                ->retry(2, 500, fn ($exception) => $exception instanceof ConnectionException, throw: false)
                ->get($path, $query + ['access_token' => config('services.gumroad.access_token')]);
        } catch (ConnectionException $e) {
            throw new GumroadApiException('Could not reach Gumroad: ' . $e->getMessage(), previous: $e);
        }

        if ($response->status() === 401) {
            throw new GumroadApiException('Gumroad rejected the access token (401). Check GUMROAD_ACCESS_TOKEN and its view_sales scope.');
        }

        if ($response->serverError() || $response->status() === 429) {
            throw new GumroadApiException("Gumroad API returned HTTP {$response->status()}.");
        }

        return $response;
    }
}
