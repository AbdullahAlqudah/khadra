<?php

namespace App\Modules\ArtificialIntelligence\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AiImageStorage
{
    public function disk(): FilesystemAdapter
    {
        return Storage::disk('khadra_ai_private');
    }

    public function store(int $userId, UploadedFile $file): array
    {
        $bytes = file_get_contents($file->getRealPath());
        if ($bytes === false) {
            throw ValidationException::withMessages(['image' => 'Unable to read uploaded image.']);
        }

        $normalized = app(AiVisionImage::class)->normalize($bytes);
        $path = $userId.'/'.Str::ulid().'.jpg';
        $this->disk()->put($path, $normalized);

        return ['path' => $path, 'mime' => 'image/jpeg', 'size' => strlen($normalized)];
    }

    public function ownedPath(int $userId, string $path): string
    {
        abort_unless(
            preg_match('/^'.preg_quote((string) $userId, '/').'\/[0-9A-HJKMNP-TV-Z]{26}\.(jpg|png|webp)$/D', $path) === 1,
            404
        );

        abort_unless($this->disk()->exists($path), 404);
        return $path;
    }

    public function forAnalysis(int $userId, string $path): string
    {
        $path = $this->ownedPath($userId, $path);
        $size = $this->disk()->size($path);
        if ($size < 1 || $size > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['image' => 'Stored image size is invalid.']);
        }

        // Older uploads might still contain metadata; never transmit the original.
        return app(AiVisionImage::class)->normalize($this->disk()->get($path));
    }

    public function delete(string $path): void
    {
        $this->disk()->delete($path);
    }
}