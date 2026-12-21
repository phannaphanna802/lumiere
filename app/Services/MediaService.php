<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores validated uploads. Files get a random hash name and an extension
 * derived from their real MIME type (never from the client file name).
 */
class MediaService
{
    public function storeImage(UploadedFile $file, string $directory): string
    {
        return $file->store(trim($directory, '/'), 'public');
    }

    public function storePrivate(UploadedFile $file, string $directory): string
    {
        return $file->store(trim($directory, '/'), 'local');
    }

    public function deletePublic(?string $path): void
    {
        // Demo images shipped with the seeder are shared between records - keep them.
        if ($path && ! str_starts_with($path, 'demo/')) {
            Storage::disk('public')->delete($path);
        }
    }

    public function replaceImage(?UploadedFile $file, ?string $currentPath, string $directory): ?string
    {
        if (! $file) {
            return $currentPath;
        }

        $this->deletePublic($currentPath);

        return $this->storeImage($file, $directory);
    }
}
