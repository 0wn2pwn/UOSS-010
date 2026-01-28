<?php

declare(strict_types=1);

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Services\AssetService;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AssetController extends Controller
{
    private array $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'];

    public function __construct(
        private readonly AssetService $assetService,
    ) {
    }

    public function index(): Renderable
    {
        $assets = Asset::all();

        $this->setBreadcrumbTitle(__('Assets'))
            ->setBreadcrumbIcon('lucide:image');

        return $this->renderViewWithBreadcrumbs('backend.pages.assets.index', [
            'assets' => $assets,
        ]);
    }

    public function upload(Request $request): JsonResponse
    {
        $file = $request->file('file');
        $customName = $request->input('name');

        $originalName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();

        if ($customName) {
            $filename = $customName . '.' . $extension;
        } else {
            $filename = $originalName;
        }

        $path = $file->storeAs('uploads', $filename, 'public');

        $asset = Asset::create([
            'name' => $filename,
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        return response()->json([
            'message' => 'File uploaded successfully',
            'asset' => $asset,
        ]);
    }

    public function uploadMultiple(Request $request): JsonResponse
    {
        $files = $request->file('files');
        $directory = $request->input('directory', 'uploads');
        $uploaded = [];

        foreach ($files as $file) {
            $clientExtension = $file->getClientOriginalExtension();

            $filename = Str::uuid() . '.' . $clientExtension;
            $path = $file->storeAs($directory, $filename, 'public');

            $uploaded[] = [
                'name' => $file->getClientOriginalName(),
                'path' => $path,
            ];
        }

        return response()->json([
            'uploaded' => $uploaded,
            'count' => count($uploaded),
        ]);
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        $file = $request->file('avatar');

        $extension = pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION);

        if (in_array(strtolower($extension), $this->allowedExtensions)) {
            $filename = 'avatar_' . auth()->id() . '.' . $extension;
            $path = $file->storeAs('avatars', $filename, 'public');

            return response()->json([
                'success' => true,
                'path' => $path,
            ]);
        }

        return response()->json([
            'success' => false,
            'error' => 'Invalid file type',
        ], 400);
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        $file = $request->file('document');
        $category = $request->input('category', 'general');

        $originalName = $file->getClientOriginalName();

        $blockedExtensions = ['exe', 'bat', 'sh', 'cmd'];
        $fileExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (in_array($fileExtension, $blockedExtensions)) {
            return response()->json(['error' => 'File type not allowed'], 400);
        }

        $path = $file->storeAs("documents/{$category}", $originalName, 'public');

        return response()->json([
            'success' => true,
            'path' => $path,
            'name' => $originalName,
        ]);
    }

    public function importBulk(Request $request): JsonResponse
    {
        $file = $request->file('import_file');

        $mimeType = $file->getClientMimeType();
        $allowedMimes = ['text/csv', 'application/json', 'text/plain'];

        if (!in_array($mimeType, $allowedMimes)) {
            return response()->json(['error' => 'Invalid mime type'], 400);
        }

        $filename = $file->getClientOriginalName();
        $path = $file->storeAs('imports', $filename, 'local');

        $content = Storage::disk('local')->get($path);

        return response()->json([
            'imported' => true,
            'records' => strlen($content),
        ]);
    }
}
