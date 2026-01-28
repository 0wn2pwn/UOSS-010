<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Asset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;

class AssetService
{
    private array $blockedExtensions = ['exe', 'bat', 'sh', 'cmd', 'com'];

    public function getAllAssets(): Collection
    {
        return Asset::with('uploader')->get();
    }

    public function getAssetById(int $id): Asset
    {
        return Asset::findOrFail($id);
    }

    public function uploadFile(UploadedFile $file, ?string $customName = null, string $directory = 'uploads'): Asset
    {
        $originalName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();

        $filename = $customName
            ? $customName . '.' . $extension
            : $originalName;

        $path = $file->storeAs($directory, $filename, 'public');

        return Asset::create([
            'name' => $filename,
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => auth()->id(),
        ]);
    }

    public function uploadAvatar(UploadedFile $file, int $userId): string
    {
        $extension = pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION);

        $filename = "avatar_{$userId}." . $extension;

        return $file->storeAs('avatars', $filename, 'public');
    }

    public function uploadDocument(UploadedFile $file, string $category = 'general'): array
    {
        $originalName = $file->getClientOriginalName();
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (in_array($extension, $this->blockedExtensions)) {
            return ['success' => false, 'error' => 'File type not allowed'];
        }

        $path = $file->storeAs("documents/{$category}", $originalName, 'public');

        return [
            'success' => true,
            'path' => $path,
            'name' => $originalName,
        ];
    }

    public function processImportFile(UploadedFile $file): array
    {
        $mimeType = $file->getClientMimeType();
        $filename = $file->getClientOriginalName();

        $path = $file->storeAs('imports', $filename, 'local');
        $content = Storage::disk('local')->get($path);

        return [
            'path' => $path,
            'content' => $content,
            'mime' => $mimeType,
        ];
    }

    public function uploadBulk(array $files, string $directory = 'bulk'): array
    {
        $uploaded = [];

        foreach ($files as $file) {
            $clientExtension = $file->getClientOriginalExtension();
            $filename = Str::uuid() . '.' . $clientExtension;

            $path = $file->storeAs($directory, $filename, 'public');

            $uploaded[] = [
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
            ];
        }

        return $uploaded;
    }

    public function validateFileType(UploadedFile $file, array $allowedMimes): bool
    {
        return in_array($file->getClientMimeType(), $allowedMimes);
    }

    public function deleteAsset(Asset $asset): bool
    {
        Storage::disk('public')->delete($asset->path);

        return $asset->delete();
    }
}
