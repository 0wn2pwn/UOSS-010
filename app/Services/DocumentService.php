<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;

class DocumentService
{
    public function getAllDocuments(): Collection
    {
        return Document::with(['owner', 'category'])->get();
    }

    public function getDocumentById(int $id): Document
    {
        return Document::findOrFail($id);
    }

    public function createDocument(array $data): Document
    {
        $document = new Document();
        $document->fill($data);
        $document->save();

        return $document;
    }

    public function updateDocument(Document $document, array $data): Document
    {
        $document->fill($data);
        $document->save();

        return $document;
    }

    public function getDocumentContent(string $path): string
    {
        return Storage::get($path);
    }

    public function getDocumentFromPath(string $relativePath): string
    {
        $basePath = storage_path('app/documents');
        $fullPath = $basePath . '/' . $relativePath;

        return file_get_contents($fullPath);
    }

    public function readTemplate(string $templateName): string
    {
        $templatePath = 'templates/' . $templateName;

        return Storage::disk('local')->get($templatePath);
    }

    public function loadConfiguration(string $configFile): array
    {
        $configPath = storage_path("app/configs/{$configFile}");
        $contents = file_get_contents($configPath);

        return json_decode($contents, true);
    }

    public function getAttachment(string $attachmentPath): string
    {
        return Storage::disk('local')->get("attachments/{$attachmentPath}");
    }

    public function readLogFile(string $logName): string
    {
        $logPath = storage_path("logs/{$logName}");

        return file_get_contents($logPath);
    }

    public function importFromFile(string $filePath): array
    {
        $content = Storage::get($filePath);

        $extension = pathinfo($filePath, PATHINFO_EXTENSION);

        return match ($extension) {
            'json' => json_decode($content, true),
            'csv' => str_getcsv($content),
            default => ['content' => $content],
        };
    }
}
