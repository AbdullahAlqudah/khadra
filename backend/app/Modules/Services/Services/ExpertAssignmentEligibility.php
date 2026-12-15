<?php

namespace App\Modules\Services\Services;

use App\Models\User;
use App\Modules\Identity\Verification\Services\ExpertEligibilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpertAssignmentEligibility
{
    public function __construct(
        private readonly ExpertEligibilityService $eligibility
    ) {}

    public function resolve(
        string $expertPublicId,
        string $mode,
        int $customerId
    ): User {
        if (!in_array($mode, ['online', 'field'], true)) {
            throw ValidationException::withMessages([
                'consultation_mode' => 'Invalid consultation mode.',
            ]);
        }

        $profile = DB::table('expert_profiles')
            ->where('public_id', $expertPublicId)
            ->first();

        abort_unless($profile, 404);

        $expert = User::query()
            ->whereKey($profile->user_id)
            ->firstOrFail();

        if ((int) $expert->id === $customerId) {
            throw ValidationException::withMessages([
                'expert' => 'Self-assignment is prohibited.',
            ]);
        }

        $eligible = match ($mode) {
            'online' => $this->eligibility
                ->canOfferOnlineConsultations($expert),

            'field' => $this->eligibility
                ->canOfferFieldConsultations($expert),
        };

        if (!$eligible) {
            throw ValidationException::withMessages([
                'expert' =>
                    'The selected expert is not eligible for this consultation mode.',
            ]);
        }

        return $expert;
    }
}