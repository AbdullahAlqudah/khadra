<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Modules\Partners\Models\Activity;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerActivity;
use App\Shared\Services\Security\SecurityEventService;
use App\Shared\Services\Transactions\DocumentSequenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PartnerRegistrationService
{
    public function __construct(
        private readonly DocumentSequenceService $sequences,
        private readonly SecurityEventService $securityEvents,
        private readonly SessionSecurityService $sessionSecurity
    ) {}

    public function register(
        Request $request,
        User $user,
        array $data
    ): Partner {
        $setting = DB::table('system_settings')
            ->where('key', 'registration.partner_enabled')
            ->value('value');

        if (
            $setting === null ||
            json_decode($setting, true) !== true
        ) {
            throw ValidationException::withMessages([
                'registration' =>
                    'Partner registration is currently unavailable.',
            ]);
        }

        return DB::transaction(function () use (
            $request,
            $user,
            $data
        ) {
            $user = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                !$user->isActive() ||
                !$user->email_verified_at ||
                !$this->sessionSecurity->isValid($request, $user)
            ) {
                throw ValidationException::withMessages([
                    'account' =>
                        'A verified account and valid session are required.',
                ]);
            }

            if (
                Partner::query()
                    ->where('user_id', $user->getKey())
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'partner' =>
                        'A partner profile already exists.',
                ]);
            }

            $activities = Activity::query()
                ->whereIn('code', $data['activities'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->get();

            if ($activities->count() !== count($data['activities'])) {
                throw ValidationException::withMessages([
                    'activities' =>
                        'One or more activities are unavailable.',
                ]);
            }

            $partner = new Partner();

            $partner->forceFill([
                'public_id' => (string) Str::ulid(),

                'partner_number' =>
                    $this->sequences->next('partner'),

                'partner_type' => 'individual',

                'user_id' => $user->getKey(),

                'organization_id' => null,

                'status' => 'pending',

                'verification_status' => 'unverified',

                'verified_at' => null,
            ])->save();

            foreach ($activities as $activity) {

                $partnerActivity = new PartnerActivity();

                $partnerActivity->forceFill([
                    'public_id' => (string) Str::ulid(),

                    'partner_id' => $partner->getKey(),

                    'activity_id' => $activity->getKey(),

                    'status' => 'inactive',

                    'verification_status' => 'unverified',

                    'approval_status' => 'pending',
                ])->save();
            }

            $user->assignRole('partner');

            $this->securityEvents->record(
                $request,
                'auth.partner.registered',
                'info',
                'success',
                $user
            );

            return $partner;

        }, 3);
    }
}