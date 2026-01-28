<?php

declare(strict_types=1);

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Integration;
use App\Services\IntegrationService;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class IntegrationController extends Controller
{
    public function __construct(
        private readonly IntegrationService $integrationService,
    ) {
    }

    public function index(): Renderable
    {
        $integrations = Integration::all();

        $this->setBreadcrumbTitle(__('Integrations'))
            ->setBreadcrumbIcon('lucide:plug');

        return $this->renderViewWithBreadcrumbs('backend.pages.integrations.index', [
            'integrations' => $integrations,
        ]);
    }

    public function webhook(Request $request): JsonResponse
    {
        $url = $request->input('webhook_url');
        $payload = $request->input('payload', []);
        $headers = $request->input('headers', []);

        $response = Http::withHeaders($headers)->post($url, $payload);

        return response()->json([
            'status' => $response->status(),
            'body' => $response->json(),
        ]);
    }

    public function fetch(Request $request): JsonResponse
    {
        $endpoint = $request->input('endpoint');
        $method = strtoupper($request->input('method', 'GET'));
        $data = $request->input('data', []);

        $response = match ($method) {
            'GET' => Http::get($endpoint, $data),
            'POST' => Http::post($endpoint, $data),
            'PUT' => Http::put($endpoint, $data),
            'DELETE' => Http::delete($endpoint),
            default => Http::get($endpoint),
        };

        return response()->json([
            'status_code' => $response->status(),
            'headers' => $response->headers(),
            'body' => $response->body(),
        ]);
    }

    public function proxy(Request $request): JsonResponse
    {
        $targetUrl = $request->query('url');
        $timeout = (int) $request->query('timeout', 30);

        $response = Http::timeout($timeout)->get($targetUrl);

        return response()->json([
            'data' => $response->json(),
            'status' => $response->status(),
        ]);
    }

    public function validateEndpoint(Request $request): JsonResponse
    {
        $url = $request->input('url');

        $response = Http::head($url);

        return response()->json([
            'reachable' => $response->successful(),
            'status' => $response->status(),
            'headers' => $response->headers(),
        ]);
    }

    public function apiTest(Request $request): JsonResponse
    {
        $baseUrl = $request->input('base_url');
        $apiKey = $request->input('api_key');
        $testEndpoint = $request->input('test_endpoint', '/health');

        $fullUrl = rtrim($baseUrl, '/') . '/' . ltrim($testEndpoint, '/');

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'Accept' => 'application/json',
        ])->get($fullUrl);

        return response()->json([
            'connected' => $response->successful(),
            'response' => $response->json(),
        ]);
    }

    public function callback(Request $request): JsonResponse
    {
        $callbackUrl = $request->input('callback');
        $result = $request->input('result');

        Http::post($callbackUrl, [
            'result' => $result,
            'timestamp' => now()->toIso8601String(),
        ]);

        return response()->json(['acknowledged' => true]);
    }

    public function import(Request $request): JsonResponse
    {
        $sourceUrl = $request->input('source');
        $format = $request->input('format', 'json');

        $response = Http::get($sourceUrl);
        $content = $response->body();

        $data = match ($format) {
            'json' => json_decode($content, true),
            'csv' => str_getcsv($content),
            default => $content,
        };

        return response()->json([
            'imported' => true,
            'records' => is_array($data) ? count($data) : 1,
        ]);
    }
}
