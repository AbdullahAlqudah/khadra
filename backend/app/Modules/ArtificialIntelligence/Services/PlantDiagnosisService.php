<?php

namespace App\Modules\ArtificialIntelligence\Services;

use App\Modules\ArtificialIntelligence\Models\AiPlantDiagnosis;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PlantDiagnosisService
{
    public function __construct(
        private AiImageStorage $storage,
        private AiUsageService $usage
    ) {}

    public function index(int $userId)
    {
        return AiPlantDiagnosis::query()
            ->where('user_id', $userId)
            ->latest('id')
            ->paginate(20);
    }

    public function find(int $userId, string $id): AiPlantDiagnosis
    {
        return AiPlantDiagnosis::query()
            ->where('user_id', $userId)
            ->where('public_id', $id)
            ->firstOrFail();
    }

    public function create(int $userId, array $input): AiPlantDiagnosis
    {
        $data = Validator::make($input, [
            'image' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                'dimensions:max_width=4096,max_height=4096',
            ],
            'symptoms' => ['nullable', 'string', 'max:4000'],
            'language' => ['required', 'in:ar,en'],
            'plant_species_id' => [
                'nullable',
                'integer',
                Rule::exists('plant_species', 'id')
                    ->where('is_active', true)
                    ->where('publication_status', 'published'),
            ],
        ])->validate();

        /** @var UploadedFile $image */
        $image = $data['image'];

        $path = $this->storage->store($userId, $image);

        try {
            return DB::transaction(function () use (
                $userId,
                $data,
                $image,
                $path
            ) {
                $diagnosis = AiPlantDiagnosis::create([
                    'user_id' => $userId,
                    'plant_species_id' => $data['plant_species_id'] ?? null,
                    'image_path' => $path,
                    'image_mime' => $image->getMimeType(),
                    'image_size' => $image->getSize(),
                    'symptoms' => $data['symptoms'] ?? null,
                    'language' => $data['language'],
                    'status' => 'awaiting_provider',
                    'requires_expert' => true,
                ]);

                $this->usage->record(
                    $userId,
                    'plant_diagnosis',
                    'awaiting_provider'
                );

                return $diagnosis;
            });
        } catch (\Throwable $exception) {
            $this->storage->delete($path);

            throw $exception;
        }
    }

    public function image(int $userId, string $id)
    {
        $diagnosis = $this->find($userId, $id);

        return $this->storage->disk()->response(
            $diagnosis->image_path,
            null,
            [
                'Content-Type' => $diagnosis->image_mime,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}