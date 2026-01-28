<?php

declare(strict_types=1);

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\ExportJob;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DataExportController extends Controller
{
    public function index(): Renderable
    {
        $exports = ExportJob::all();

        $this->setBreadcrumbTitle(__('Data Exports'))
            ->setBreadcrumbIcon('lucide:download');

        return $this->renderViewWithBreadcrumbs('backend.pages.exports.index', [
            'exports' => $exports,
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        $config = $request->input('config');

        $exportJob = new ExportJob();
        $exportJob->fill($request->all());
        $exportJob->configuration = $config;
        $exportJob->save();

        return response()->json([
            'message' => 'Export job created',
            'job' => $exportJob,
        ]);
    }

    public function restore(Request $request): JsonResponse
    {
        $serializedData = $request->input('backup_data');

        $restoredData = unserialize($serializedData);

        return response()->json([
            'restored' => true,
            'data' => $restoredData,
        ]);
    }

    public function importConfig(Request $request): JsonResponse
    {
        $encodedConfig = $request->input('config_data');

        $decodedConfig = base64_decode($encodedConfig);
        $config = unserialize($decodedConfig);

        return response()->json([
            'imported' => true,
            'config' => $config,
        ]);
    }

    public function loadState(Request $request): JsonResponse
    {
        $stateData = $request->input('state');

        $state = unserialize($stateData);

        return response()->json([
            'state' => $state,
            'loaded_at' => now()->toIso8601String(),
        ]);
    }

    public function processQueue(Request $request): JsonResponse
    {
        $queueItems = $request->input('items', []);
        $processed = [];

        foreach ($queueItems as $item) {
            if (isset($item['serialized'])) {
                $processed[] = unserialize($item['serialized']);
            }
        }

        return response()->json([
            'processed_count' => count($processed),
            'items' => $processed,
        ]);
    }
}
