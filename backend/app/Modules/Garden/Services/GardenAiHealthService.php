<?php

namespace App\Modules\Garden\Services;

use App\Modules\ArtificialIntelligence\Models\AiPlantDiagnosis;
use App\Modules\Garden\Models\GardenPlant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class GardenAiHealthService
{
    public function __construct(private GardenService $gardens) {}

    public function options(int $userId, string $plantId)
    {
        $plant = $this->gardens->plant($userId, $plantId);
        return DB::table('ai_plant_diagnoses')
            ->where('user_id', $userId)->where('status', 'completed')
            ->whereNotNull('result')
            ->whereExists(function ($query) {
                $query->selectRaw('1')->from('ai_diagnosis_attempts as a')
                    ->whereColumn('a.ai_plant_diagnosis_id', 'ai_plant_diagnoses.id')->where('a.status', 'completed');
            })
            ->where(function ($query) use ($plant) {
                $query->whereNull('plant_species_id');
                if ($plant->plant_species_id) {
                    $query->orWhere('plant_species_id', $plant->plant_species_id);
                }
            })
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('garden_ai_health_links as h')
                    ->whereColumn('h.ai_plant_diagnosis_id', 'ai_plant_diagnoses.id');
            })
            ->latest('id')->paginate(20, ['public_id', 'symptoms', 'created_at', 'processed_at', 'status']);
    }

    public function attach(int $userId, string $plantId, array $input): array
    {
        $data = Validator::make($input, [
            'diagnosis_public_id' => ['required', 'ulid'],
            'observed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'severity' => ['required', 'in:low,moderate,high,critical'],
            'symptoms' => ['required', 'string', 'max:5000'],
            'confirmed_plant' => ['required', 'accepted'],
        ])->validate();

        return $this->gardens->withActivePlant($userId, $plantId, function (GardenPlant $plant) use ($userId, $data) {
            $diagnosis = AiPlantDiagnosis::where('user_id', $userId)->where('public_id', $data['diagnosis_public_id'])->lockForUpdate()->firstOrFail();
            abort_unless($diagnosis->status === 'completed' && is_array($diagnosis->result) && ($diagnosis->result['preliminary'] ?? false) === true, 409, 'Only completed preliminary assessments may be linked.');
            abort_unless(DB::table('ai_diagnosis_attempts')->where('ai_plant_diagnosis_id', $diagnosis->id)
                ->where('status', 'completed')->exists(), 409, 'The assessment execution is not verified.');
            abort_unless(!$diagnosis->plant_species_id || (int) $diagnosis->plant_species_id === (int) $plant->plant_species_id, 409, 'The selected plant species differs from the assessment.');

            $existing = DB::table('garden_ai_health_links')->where('ai_plant_diagnosis_id', $diagnosis->id)->lockForUpdate()->first();
            if ($existing) {
                $log = $plant->healthLogs()->whereKey($existing->plant_health_log_id)->first();
                abort_unless($log, 409, 'This assessment is already linked to another plant.');
                return ['record' => $log, 'diagnosis_public_id' => $diagnosis->public_id, 'preliminary' => true];
            }

            $log = $plant->healthLogs()->create([
                'observed_on' => $data['observed_on'],
                'symptoms' => $data['symptoms'],
                'severity' => $data['severity'],
                'status' => 'open',
                // Neither the model nor this workflow confirms a condition or writes treatment instructions.
                'plant_health_condition_id' => null,
                'actions_taken' => null,
            ]);
            DB::table('garden_ai_health_links')->insert([
                'ai_plant_diagnosis_id' => $diagnosis->id, 'plant_health_log_id' => $log->id, 'created_at' => now(),
            ]);
            return ['record' => $log, 'diagnosis_public_id' => $diagnosis->public_id, 'preliminary' => true];
        });
    }

    public function links(int $userId, string $plantId): array
    {
        $plant = $this->gardens->plant($userId, $plantId);
        return DB::table('garden_ai_health_links as h')
            ->join('plant_health_logs as r', 'r.id', '=', 'h.plant_health_log_id')
            ->join('ai_plant_diagnoses as d', 'd.id', '=', 'h.ai_plant_diagnosis_id')
            ->where('r.garden_plant_id', $plant->id)->where('d.user_id', $userId)
            ->orderByDesc('h.id')->get(['r.public_id as health_public_id', 'd.public_id as diagnosis_public_id', 'h.created_at'])->all();
    }
}
