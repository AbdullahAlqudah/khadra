<?php

namespace App\Modules\Partners\Services;

use App\Models\User;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerActivity;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PartnerActivityProfileService
{
    private const PROFILES = [
        'supplier' => [
            'table' => 'supplier_profiles',

            'fields' => [
                'description_ar',
                'description_en',
                'supplier_type',
                'default_lead_time_days',
                'default_payment_term_days',
                'supports_wholesale',
                'supports_import',
                'provides_delivery',
            ],
        ],

        'nursery' => [
            'table' => 'nursery_profiles',

            'fields' => [
                'description_ar',
                'description_en',
                'produces_plants',
                'sells_retail',
                'sells_wholesale',
                'supports_custom_production',
                'provides_delivery',
                'allows_customer_visits',
            ],
        ],

        'service_provider' => [
            'table' => 'service_provider_profiles',

            'fields' => [
                'description_ar',
                'description_en',
                'years_of_experience',
                'provides_on_site_services',
                'provides_remote_services',
                'supports_maintenance_contracts',
                'supports_custom_quotations',
                'supports_emergency_services',
            ],
        ],
    ];

    public function __construct(
        private readonly PartnerAccessService $access,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function show(
        User $user,
        string $partnerPublicId,
        string $activityPublicId,
        string $profileType
    ): array {
        $definition = $this->definition($profileType);

        $partner = Partner::query()
            ->where('public_id', $partnerPublicId)
            ->firstOrFail();

        abort_unless(
            $this->access->canAccess($user, $partner),
            404
        );

        $activity = $this->findActivity(
            $partner,
            $activityPublicId,
            $profileType
        );

        return $this->profileResponse(
            $activity,
            $definition
        );
    }

    public function update(
        Request $request,
        User $user,
        string $partnerPublicId,
        string $activityPublicId,
        string $profileType,
        array $data
    ): array {
        $definition = $this->definition($profileType);

        return DB::transaction(function () use (
            $request,
            $user,
            $partnerPublicId,
            $activityPublicId,
            $profileType,
            $definition,
            $data
        ) {
            $user = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $this->sessionSecurity->isValid(
                    $request,
                    $user
                ),
                403
            );

            $partnerSnapshot = Partner::query()
                ->where('public_id', $partnerPublicId)
                ->firstOrFail();

            if ($partnerSnapshot->organization_id !== null) {
                Organization::query()
                    ->whereKey(
                        $partnerSnapshot->organization_id
                    )
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $partner = Partner::query()
                ->whereKey($partnerSnapshot->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $this->access->canManage($user, $partner),
                403
            );

            $activity = $this->findActivity(
                $partner,
                $activityPublicId,
                $profileType,
                true
            );

            abort_unless(
                $this->access->canManageActivity(
                    $user,
                    $partner,
                    $activity
                ),
                403
            );

            abort_if(
                $activity->suspended_at !== null,
                403,
                'This activity is suspended.'
            );

            $data = array_intersect_key(
                $data,
                array_flip($definition['fields'])
            );

            if ($data === []) {
                throw ValidationException::withMessages([
                    'profile' =>
                        'Provide at least one profile field.',
                ]);
            }

            $table = $definition['table'];

            $existing = DB::table($table)
                ->where(
                    'partner_activity_id',
                    $activity->id
                )
                ->lockForUpdate()
                ->first();

            if ($existing) {
                DB::table($table)
                    ->where(
                        'partner_activity_id',
                        $activity->id
                    )
                    ->update(array_merge($data, [
                        'updated_at' => now(),
                    ]));
            } else {
                DB::table($table)->insert(
                    array_merge($data, [
                        'partner_activity_id' => $activity->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])
                );
            }

            $this->securityEvents->record(
                $request,
                'partner.activity.profile.updated',
                'info',
                'success',
                $user
            );

            return $this->profileResponse(
                $activity,
                $definition
            );

        }, 3);
    }

    private function findActivity(
        Partner $partner,
        string $activityPublicId,
        string $profileType,
        bool $lock = false
    ): PartnerActivity {
        $query = PartnerActivity::query()
            ->where('partner_id', $partner->id)
            ->where('public_id', $activityPublicId)
            ->whereIn(
                'activity_id',
                DB::table('activities')
                    ->select('id')
                    ->where('code', $profileType)
                    ->where('is_active', true)
            );

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    private function definition(string $type): array
    {
        abort_unless(
            isset(self::PROFILES[$type]),
            404
        );

        return self::PROFILES[$type];
    }

    private function profileResponse(
        PartnerActivity $activity,
        array $definition
    ): array {
        $profile = DB::table($definition['table'])
            ->where(
                'partner_activity_id',
                $activity->id
            )
            ->select($definition['fields'])
            ->first();

        $profileData = $profile
            ? (array) $profile
            : null;

        if ($profileData !== null) {
            foreach ($profileData as $key => $value) {
                if (
                    str_starts_with($key, 'supports_')
                    || str_starts_with($key, 'provides_')
                    || str_starts_with($key, 'sells_')
                    || str_starts_with($key, 'allows_')
                    || $key === 'produces_plants'
                ) {
                    $profileData[$key] = (bool) $value;
                }
            }
        }

        return [
            'activity_public_id' => $activity->public_id,

            'status' => $activity->status,

            'approval_status' => $activity->approval_status,

            'verification_status' =>
                $activity->verification_status,

            'profile_exists' => $profile !== null,

            'profile' => $profileData,
        ];
    }
}