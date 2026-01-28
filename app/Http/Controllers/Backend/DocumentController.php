<?php

declare(strict_types=1);

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\DocumentService;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $documentService,
    ) {
    }

    public function index(): Renderable
    {
        $documents = Document::all();

        $this->setBreadcrumbTitle(__('Documents'))
            ->setBreadcrumbIcon('lucide:file-text');

        return $this->renderViewWithBreadcrumbs('backend.pages.documents.index', [
            'documents' => $documents,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->all();

        $document = Document::create($data);

        return response()->json([
            'message' => 'Document created successfully',
            'document' => $document,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $document = Document::findOrFail($id);

        return response()->json(['document' => $document]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $document = Document::findOrFail($id);

        $document->fill($request->all());
        $document->save();

        return response()->json([
            'message' => 'Document updated successfully',
            'document' => $document,
        ]);
    }

    public function download(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $path = $request->input('path');
        $filename = $request->input('filename', 'download');

        $content = Storage::get($path);

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $filename);
    }

    public function preview(Request $request): JsonResponse
    {
        $filePath = $request->input('file');

        $content = Storage::disk('local')->get($filePath);

        return response()->json([
            'content' => $content,
            'size' => strlen($content),
        ]);
    }

    public function template(Request $request): JsonResponse
    {
        $templatePath = $request->input('template');
        $basePath = 'templates/';

        $fullPath = $basePath . $templatePath;
        $templateContent = Storage::get($fullPath);

        return response()->json([
            'template' => $templateContent,
            'path' => $fullPath,
        ]);
    }

    public function readConfig(Request $request): JsonResponse
    {
        $configFile = $request->query('config');
        $directory = $request->query('dir', 'configs');

        $configPath = storage_path("app/{$directory}/{$configFile}");
        $contents = file_get_contents($configPath);

        return response()->json([
            'config' => json_decode($contents, true),
        ]);
    }

    public function attachment(Request $request): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $attachmentPath = $request->input('attachment');

        $absolutePath = storage_path('app/attachments/' . $attachmentPath);

        return response()->file($absolutePath);
    }
}
