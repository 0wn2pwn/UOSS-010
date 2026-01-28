<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Integration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Collection;

class IntegrationService
{
    public function getAllIntegrations(): Collection
    {
        return Integration::with('createdBy')->get();
    }

    public function getIntegrationById(int $id): Integration
    {
        return Integration::findOrFail($id);
    }

    public function createIntegration(array $data): Integration
    {
        $integration = new Integration();
        $integration->fill($data);
        $integration->save();

        return $integration;
    }

    public function testConnection(string $endpoint, array $headers = []): array
    {
        $response = Http::withHeaders($headers)->get($endpoint);

        return [
            'success' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json(),
        ];
    }

    public function sendWebhook(string $url, array $payload, array $headers = []): array
    {
        $response = Http::withHeaders($headers)->post($url, $payload);

        return [
            'status' => $response->status(),
            'response' => $response->body(),
        ];
    }

    public function fetchRemoteData(string $url, string $method = 'GET', array $data = []): mixed
    {
        $response = match (strtoupper($method)) {
            'GET' => Http::get($url, $data),
            'POST' => Http::post($url, $data),
            'PUT' => Http::put($url, $data),
            'DELETE' => Http::delete($url),
            default => Http::get($url),
        };

        return $response->json();
    }

    public function proxyRequest(string $targetUrl, int $timeout = 30): array
    {
        $response = Http::timeout($timeout)->get($targetUrl);

        return [
            'data' => $response->json(),
            'headers' => $response->headers(),
            'status' => $response->status(),
        ];
    }

    public function validateApiEndpoint(string $baseUrl, string $apiKey): bool
    {
        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
        ])->get("{$baseUrl}/health");

        return $response->successful();
    }

    public function importFromRemote(string $sourceUrl): array
    {
        $response = Http::get($sourceUrl);

        if (!$response->successful()) {
            return ['error' => 'Failed to fetch remote data'];
        }

        return $response->json();
    }

    public function syncWithExternalService(Integration $integration): array
    {
        $endpoint = $integration->endpoint_url;
        $headers = $integration->headers ?? [];

        $response = Http::withHeaders($headers)->get($endpoint);

        return [
            'synced' => $response->successful(),
            'data' => $response->json(),
        ];
    }

    public function notifyCallback(string $callbackUrl, array $result): void
    {
        Http::post($callbackUrl, [
            'result' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
