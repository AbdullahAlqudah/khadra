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
        return Storage::build([
            'driver' => 'local',
            'root' => storage_path('app/private/khadra-ai'),
            'visibility' => 'private',
            'throw' => true,
        ]);
    }

    public function store(int $userId, UploadedFile $file): string
    {
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        $extension = $extensions[$file->getMimeType()] ?? null;

        if (!$extension) {
            throw ValidationException::withMessages([
                'image' => 'Unsupported image format.',
            ]);
        }

        $path = $userId.'/'.Str::ulid().'.'.$extension;

        $stream = fopen($file->getRealPath(), 'rb');

        if ($stream === false) {
            throw new \RuntimeException('Unable to read uploaded image.');
        }

        try {
            $this->disk()->put($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $path;
    }

    public function delete(string $path): void
    {
        $this->disk()->delete($path);
    }
}