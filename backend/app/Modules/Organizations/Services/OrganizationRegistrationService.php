<?php

namespace App\Modules\Organizations\Services;

use App\Models\User;
use App\Modules\Customers\Models\Customer;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Enums\MembershipRole;
use App\Modules\Partners\Models\Activity;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerActivity;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use App\Shared\Services\Transactions\DocumentSequenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrganizationRegistrationService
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
    ): Organization {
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
                abort(403, 'A verified account is required.');
            }

            $asCustomer = (bool) $data['register_as_customer'];

            $asPartner = (bool) $data['register_as_partner'];

            if (!$asCustomer && !$asPartner) {
                throw ValidationException::withMessages([
                    'registration' =>
                        'Select at least one registration type.',
                ]);
            }

            if ($asCustomer) {
                $this->ensureRegistrationEnabled('customer');
            }

            if ($asPartner) {
                $this->ensureRegistrationEnabled('partner');
            }

            $organization = new Organization();

            $organization->forceFill([
                'public_id' => (string) Str::ulid(),

                'legal_name' => $data['legal_name'],

                'commercial_name' =>
                    $data['commercial_name'] ?? null,

                'registration_number' =>
                    $data['registration_number'],

                'tax_number' =>
                    $data['tax_number'] ?? null,

                'legal_structure' =>
                    $data['legal_structure'] ?? null,

                'country_id' => $data['country_id'],

                'business_email' => $data['business_email'],

                'business_phone' =>
                    $data['business_phone'] ?? null,

                'organization_kind' => 'company',

                'status' => 'pending',

                'verification_status' => 'unverified',
            ])->save();

            $membership = new OrganizationMember();

            $membership->forceFill([
                'organization_id' =>
                    $organization->getKey(),

                'user_id' => $user->getKey(),

                'invited_by_user_id' => null,

                'status' => 'active',

                'membership_role' =>
                    MembershipRole::OWNER->value,

                'joined_at' => now(),

                'left_at' => null,
            ])->save();

            if ($asCustomer) {
                $this->createCustomer(
                    $organization,
                    $user
                );
            }

            if ($asPartner) {
                $this->createPartner(
                    $organization,
                    $user,
                    $data['activities'] ?? []
                );
            }

            $this->securityEvents->record(
                $request,
                'organization.registered',
                'info',
                'success',
                $user
            );

            return $organization;

        }, 3);
    }

    private function createCustomer(
        Organization $organization,
        User $user
    ): void {
        $customer = new Customer();

        $customer->forceFill([
            'public_id' => (string) Str::ulid(),

            'customer_number' =>
                $this->sequences->next('customer'),

            'customer_type' => 'organization',

            'user_id' => null,

            'organization_id' =>
                $organization->getKey(),

            'status' => 'active',
        ])->save();

        $user->assignRole('customer');
    }

    private function createPartner(
        Organization $organization,
        User $user,
        array $activityCodes
    ): void {
        $activities = Activity::query()
            ->whereIn('code', $activityCodes)
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if (
            $activities->isEmpty() ||
            $activities->count() !== count($activityCodes)
        ) {
            throw ValidationException::withMessages([
                'activities' =>
                    'Invalid or unavailable activities.',
            ]);
        }

        $partner = new Partner();

        $partner->forceFill([
            'public_id' => (string) Str::ulid(),

            'partner_number' =>
                $this->sequences->next('partner'),

            'partner_type' => 'organization',

            'user_id' => null,

            'organization_id' =>
                $organization->getKey(),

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
    }

    private function ensureRegistrationEnabled(
        string $type
    ): void {
        $value = DB::table('system_settings')
            ->where('key', 'registration.' . $type . '_enabled')
            ->value('value');

        if (
            $value === null ||
            json_decode($value, true) !== true
        ) {
            throw ValidationException::withMessages([
                'registration' =>
                    'The requested registration type is unavailable.',
            ]);
        }
    }
}