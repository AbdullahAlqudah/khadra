<?php

namespace App\Modules\Commerce\Services;

use App\Modules\Commerce\Http\Controllers\CatalogController;
use App\Modules\Agriculture\Services\PublicEncyclopediaService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CatalogImageService
{
    public function ownerColumn(string $kind): string
    {
        return match ($kind) {
            'product' => 'product_id',
            'plant' => 'plant_species_id',
            default => abort(404),
        };
    }

    public function owner(string $kind, string $publicId, bool $lock = false): object
    {
        $table = match ($kind) {
            'product' => 'products',
            'plant' => 'plant_species',
            default => abort(404),
        };
        $query = DB::table($table)->where('public_id', $publicId);
        if ($lock) {
            $query->lockForUpdate();
        }
        $owner = $query->first();
        abort_unless($owner, 404);
        return $owner;
    }

    public function visible(string $kind, int $id): bool
    {
        $query = match ($kind) {
            'product' => app(CatalogController::class)->published(),
            'plant' => app(PublicEncyclopediaService::class)->speciesQuery(),
            default => abort(404),
        };
        return $query->where('p.id', $id)->exists();
    }

    public function disk()
    {
        return Storage::disk('catalog_media');
    }

    private function imageQuery(string $kind, int $id): Builder
    {
        return DB::table('catalog_images')->where($this->ownerColumn($kind), $id);
    }

    private function present(object $row, bool $admin = false): array
    {
        $result = [
            'public_id' => $row->public_id,
            'alt_ar' => $row->alt_ar,
            'alt_en' => $row->alt_en,
            'credit' => $row->credit,
            'rights' => $row->rights,
            'width' => (int) $row->width,
            'height' => (int) $row->height,
            'is_primary' => (bool) $row->is_primary,
        ];
        if ($row->status === 'published') {
            $result['url'] = route('api.v1.catalog.media.show', ['image' => $row->public_id, 'size' => 'display']);
            $result['thumbnail_url'] = route('api.v1.catalog.media.show', ['image' => $row->public_id, 'size' => 'thumb']);
        }
        if ($admin) {
            $result['status'] = $row->status;
            $result['reviewed_at'] = $row->reviewed_at;
        }
        return $result;
    }

    public function adminList(string $kind, string $owner): array
    {
        $record = $this->owner($kind, $owner);
        return $this->imageQuery($kind, $record->id)
            ->orderByDesc('is_primary')->orderBy('id')->get()
            ->map(fn ($row) => $this->present($row, true))->all();
    }

    // Called only for records already scoped by the existing public queries.
    public function attach(string $kind, iterable $records, bool $gallery = false): void
    {
        $items = collect($records);
        $column = $this->ownerColumn($kind);
        $groups = DB::table('catalog_images')
            ->whereIn($column, $items->pluck('id')->all())
            ->where('status', 'published')
            ->orderByDesc('is_primary')->orderBy('id')->get()->groupBy($column);

        foreach ($items as $item) {
            $rows = $groups->get($item->id, collect());
            $item->images = ($gallery ? $rows : $rows->take(1))
                ->map(fn ($row) => $this->present($row))->values()->all();
        }
    }

    public function encode(UploadedFile $file): array
    {
        $info = @getimagesize($file->getPathname());
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] < 80 || $info[1] < 80 || $info[0] > 4096 || $info[1] > 4096
            || $info[0] * $info[1] > 12000000) {
            throw ValidationException::withMessages(['image' => 'Use a valid JPEG, PNG or WebP image: 80-4096 px, maximum 12 megapixels.']);
        }

        $image = @imagecreatefromstring(file_get_contents($file->getPathname()));
        if (!$image) {
            throw ValidationException::withMessages(['image' => 'Image could not be decoded.']);
        }

        // JPEG orientation is normalized before EXIF metadata is discarded.
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($file->getPathname())['Orientation'] ?? 1);
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($image, in_array($orientation, [2, 5, 7], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
            }
            $angle = match ($orientation) { 3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0 };
            if ($angle) {
                $rotated = imagerotate($image, $angle, 0);
                if ($rotated) {
                    $image = $rotated;
                }
            }
        }

        $result = [];
        foreach (['thumb' => 480, 'display' => 1280] as $size => $limit) {
            $ratio = min(1, $limit / max(imagesx($image), imagesy($image)));
            $width = max(1, (int) round(imagesx($image) * $ratio));
            $height = max(1, (int) round(imagesy($image) * $ratio));
            $canvas = imagecreatetruecolor($width, $height);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
            ob_start();
            try {
                $ok = imagewebp($canvas, null, 84);
                $bytes = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            if (!$ok || !$bytes || !@getimagesizefromstring($bytes)) {
                throw ValidationException::withMessages(['image' => 'Image conversion failed.']);
            }
            $result[$size] = $bytes;
            if ($size === 'display') {
                $result['width'] = $width;
                $result['height'] = $height;
            }
        }
        return $result;
    }

    public function upload(string $kind, string $owner, int $actor, UploadedFile $file, array $data): array
    {
        $this->owner($kind, $owner);
        $encoded = $this->encode($file);
        $publicId = (string) Str::ulid();
        try {
            return DB::transaction(function () use ($kind, $owner, $actor, $data, $encoded, $publicId) {
                $record = $this->owner($kind, $owner, true);
                if ($this->imageQuery($kind, $record->id)->count() >= 20) {
                    throw ValidationException::withMessages(['image' => 'Maximum 20 image records per item.']);
                }
                foreach (['thumb', 'display'] as $size) {
                    $this->disk()->put("$publicId/$size.webp", $encoded[$size]);
                }
                DB::table('catalog_images')->insert([
                    $this->ownerColumn($kind) => $record->id,
                    'public_id' => $publicId,
                    'alt_ar' => $data['alt_ar'],
                    'alt_en' => $data['alt_en'],
                    'credit' => $data['credit'],
                    'rights' => $data['rights'],
                    'width' => $encoded['width'],
                    'height' => $encoded['height'],
                    'created_by' => $actor,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                return $this->present(DB::table('catalog_images')->where('public_id', $publicId)->first(), true);
            });
        } catch (\Throwable $error) {
            $this->disk()->deleteDirectory($publicId);
            throw $error;
        }
    }

    public function change(string $kind, string $owner, string $image, int $actor, string $action, bool $confirmed): array
    {
        return DB::transaction(function () use ($kind, $owner, $image, $actor, $action, $confirmed) {
            $record = $this->owner($kind, $owner, true);
            $query = $this->imageQuery($kind, $record->id);
            $row = (clone $query)->where('public_id', $image)->lockForUpdate()->first();
            abort_unless($row, 404);
            $update = ['updated_at' => now()];
            if ($action === 'publish') {
                if (!$confirmed || !$this->disk()->exists("$image/display.webp") || !$this->disk()->exists("$image/thumb.webp")) {
                    throw ValidationException::withMessages(['image' => 'Confirm usage rights, identity and image availability.']);
                }
                $update += ['status' => 'published', 'reviewed_by' => $actor, 'reviewed_at' => now()];
            } elseif ($action === 'hide') {
                $update += ['status' => 'hidden', 'is_primary' => false, 'reviewed_by' => $actor, 'reviewed_at' => now()];
            } elseif ($action === 'cover' && $row->status === 'published') {
                (clone $query)->update(['is_primary' => false, 'updated_at' => now()]);
                $update += ['is_primary' => true];
            } else {
                throw ValidationException::withMessages(['action' => 'Publish the image before selecting a cover.']);
            }
            (clone $query)->where('id', $row->id)->update($update);
            return $this->adminList($kind, $owner);
        });
    }

    public function response(string $image, string $size, bool $admin = false)
    {
        $row = DB::table('catalog_images')->where('public_id', $image)->first();
        abort_unless($row, 404);
        if (!$admin) {
            abort_unless($row->status === 'published', 404);
            $kind = $row->product_id !== null ? 'product' : 'plant';
            abort_unless($this->visible($kind, (int) ($row->product_id ?? $row->plant_species_id)), 404);
        }
        abort_unless(in_array($size, ['thumb', 'display'], true), 404);
        $path = "$image/$size.webp";
        abort_unless($this->disk()->exists($path), 404);
        return response()->file($this->disk()->path($path), [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $admin ? 'private, no-store' : 'public, no-cache',
        ]);
    }
}
