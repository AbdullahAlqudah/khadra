<?php

namespace App\Modules\Agriculture\Services;

use App\Modules\Commerce\Services\CatalogImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class CuratedPlantImageService
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function __construct(private CatalogImageService $media) {}

    public function manifest(): array
    {
        return json_decode(file_get_contents(database_path('knowledge/mega50-images.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    private function candidate(string $key): array
    {
        foreach ($this->manifest() as $row) {
            if ($row['key'] === $key) {
                return $row;
            }
        }
        abort(404);
    }

    private function path(array $row): string
    {
        return Storage::disk('local')->path('curated-plant-images/'.$row['key'].'.jpg');
    }

    private function validImage(string $path, array $row): bool
    {
        if (!is_file($path) || filesize($path) > self::MAX_BYTES) {
            return false;
        }
        $info = @getimagesize($path);
        return $info && $info[2] === IMAGETYPE_JPEG
            && $info[0] === $row['width'] && $info[1] === $row['height'];
    }

    private function owner(array $row, bool $lock = false): ?object
    {
        $query = DB::table('plant_species')->where('slug', $row['key'])
            ->where('scientific_name', $row['scientific_name'])->where('is_active', true);
        if ($lock) {
            $query->lockForUpdate();
        }
        return $query->first();
    }

    private function existing(int $plant, array $row): ?object
    {
        return DB::table('catalog_images')->where('plant_species_id', $plant)
            ->where('credit', $row['credit'])->first();
    }

    public function listing(): array
    {
        return array_map(function (array $row): array {
            $plant = $this->owner($row);
            $existing = $plant ? $this->existing($plant->id, $row) : null;
            return [
                'key' => $row['key'], 'scientific_name' => $row['scientific_name'],
                'alt_ar' => $row['alt_ar'], 'alt_en' => $row['alt_en'],
                'author' => $row['author'], 'license' => $row['license'],
                'source_url' => $row['source_url'], 'license_url' => $row['license_url'],
                'plant_public_id' => $plant?->public_id,
                'image_public_id' => $existing?->public_id,
                'status' => !$plant ? 'identity_unavailable' : ($existing?->status ?? 'available'),
                'cached' => $this->validImage($this->path($row), $row),
            ];
        }, $this->manifest());
    }

    public function cached(string $key): bool
    {
        $row = $this->candidate($key);
        return $this->validImage($this->path($row), $row);
    }

    private function blockedUntil(): int
    {
        $disk = Storage::disk('local');
        $marker = 'curated-plant-images/retry-after';
        return $disk->exists($marker) ? (int) $disk->get($marker) : 0;
    }

    // The URL is taken only from the version-controlled manifest, never from a request.
    public function cache(string $key): void
    {
        $row = $this->candidate($key);
        $path = $this->path($row);
        if ($this->validImage($path, $row)) {
            return;
        }
        $url = $row['download_url'];
        if (!str_starts_with($url, 'https://upload.wikimedia.org/wikipedia/commons/')) {
            throw new \RuntimeException('Unexpected image host.');
        }
        $directory = dirname($path);
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('Private cache unavailable.');
        }
        $temporary = tempnam($directory, 'image-');
        if ($temporary === false) {
            throw new \RuntimeException('Cannot create temporary image.');
        }
        try {
            // Use the bounded default HTTP transport (cURL in WAMP) instead of
            // PHP's streaming handler; preserve TLS verification and no redirects.
            if ($this->blockedUntil() > time()) {
                throw new \RuntimeException('Image source cooldown is active.', 429);
            }
            $response = Http::withOptions([
                'allow_redirects' => false,
                'stream' => false,
                'on_headers' => static function (\Psr\Http\Message\ResponseInterface $headers): void {
                    if ((int) $headers->getHeaderLine('Content-Length') > self::MAX_BYTES) {
                        throw new \RuntimeException('Source image exceeds size limit.');
                    }
                },
                'progress' => static function ($total, $downloaded, $uploadTotal, $uploaded): void {
                    if ($total > self::MAX_BYTES || $downloaded > self::MAX_BYTES) {
                        throw new \RuntimeException('Source image exceeds size limit.');
                    }
                },
            ])->withHeaders([
                'User-Agent' => 'Khadra botanical encyclopedia/1.1 (operator-initiated media review)',
                'Accept' => 'image/jpeg',
                'Accept-Encoding' => 'identity',
            ])->connectTimeout(8)->timeout(25)->get($url);

            if ($response->status() === 429 || ($response->status() === 503 && $response->header('Retry-After'))) {
                $retry = trim((string) $response->header('Retry-After'));
                $until = ctype_digit($retry) ? time() + min((int) $retry, 31536000) : strtotime($retry);
                $until = max(time() + 60, $until ?: time() + 300);
                if (!Storage::disk('local')->put('curated-plant-images/retry-after', (string) $until)) {
                    throw new \RuntimeException('Source throttled; could not save the cooldown marker.', 429);
                }
                throw new \RuntimeException('Image source throttled; respect Retry-After until '.gmdate('c', $until).'.', 429);
            }
            if (!$response->ok()) {
                throw new \RuntimeException('Source returned HTTP '.$response->status().'.', $response->status());
            }
            if (!str_starts_with(strtolower((string) $response->header('Content-Type')), 'image/jpeg')) {
                throw new \RuntimeException('Source did not return a JPEG.');
            }
            if ((int) $response->header('Content-Length') > self::MAX_BYTES) {
                throw new \RuntimeException('Source image exceeds size limit.');
            }
            $bytes = $response->body();
            if (strlen($bytes) > self::MAX_BYTES) {
                throw new \RuntimeException('Source image exceeds size limit.');
            }
            if (file_put_contents($temporary, $bytes) !== strlen($bytes) || !$this->validImage($temporary, $row)) {
                throw new \RuntimeException('Source image failed identity or format checks.');
            }
            if (!@rename($temporary, $path) && !$this->validImage($path, $row)) {
                throw new \RuntimeException('Cannot store private image cache.');
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    public function import(string $key, int $actor): array
    {
        $row = $this->candidate($key);
        $plant = $this->owner($row);
        if (!$plant) {
            throw ValidationException::withMessages(['image' => 'The curated plant identity is missing or inactive.']);
        }
        if ($existing = $this->existing($plant->id, $row)) {
            return ['created' => false, 'public_id' => $existing->public_id, 'status' => $existing->status];
        }
        try {
            $this->cache($key);
        } catch (\Exception) {
            throw ValidationException::withMessages(['image' => 'The licensed source could not be downloaded or validated. Try again later.']);
        }
        return DB::transaction(function () use ($row, $actor) {
            $plant = $this->owner($row, true);
            if (!$plant) {
                throw ValidationException::withMessages(['image' => 'The curated plant identity changed.']);
            }
            if ($existing = $this->existing($plant->id, $row)) {
                return ['created' => false, 'public_id' => $existing->public_id, 'status' => $existing->status];
            }
            $path = $this->path($row);
            if (!$this->validImage($path, $row)) {
                throw ValidationException::withMessages(['image' => 'The private source image is unavailable.']);
            }
            $file = new UploadedFile($path, $row['key'].'.jpg', 'image/jpeg', null, true);
            $image = $this->media->upload('plant', $plant->public_id, $actor, $file, $row);
            return ['created' => true, 'public_id' => $image['public_id'], 'status' => $image['status']];
        });
    }
}
