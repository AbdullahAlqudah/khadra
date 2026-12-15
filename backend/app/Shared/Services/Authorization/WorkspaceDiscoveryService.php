<?php

namespace App\Shared\Services\Authorization;

use App\Models\User;
use App\Shared\Enums\Authorization\WorkspaceType;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class WorkspaceDiscoveryService
{
    public function __construct(
        private readonly EmployeeWorkspaceService $employeeWorkspaces
    ) {}

    public function discover(User $actor): array
    {
        abort_unless(
            $actor->isActive()
            && $actor->email_verified_at !== null,
            403
        );

        $workspaces = array_merge(
            $this->customerWorkspaces($actor),
            $this->partnerWorkspaces($actor),
            $this->employeeWorkspaces->discover($actor),
            $this->administrativeWorkspaces($actor)
        );

        return [
            'workspaces' => $workspaces,

            'default_workspace' =>
                $workspaces[0]['key'] ?? null,

            'total' => count($workspaces),
        ];
    }

    private function customerWorkspaces(
        User $actor
    ): array {
        $customers = DB::table('customers as customers')
            ->leftJoin(
                'organizations as organizations',
                'organizations.id',
                '=',
                'customers.organization_id'
            )
            ->where('customers.status', 'active')
            ->where(function (Builder $query) use ($actor): void {
                $query->where(
                    'customers.user_id',
                    $actor->id
                )
                ->orWhereExists(
                    function (Builder $query) use ($actor): void {
                        $query->selectRaw('1')
                            ->from('organization_members')
                            ->whereColumn(
                                'organization_members.organization_id',
                                'customers.organization_id'
                            )
                            ->where(
                                'organization_members.user_id',
                                $actor->id
                            )
                            ->where(
                                'organization_members.status',
                                'active'
                            )
                            ->whereNull(
                                'organization_members.left_at'
                            );
                    }
                );
            })
            ->where(function (Builder $query): void {
                $query->whereNull('customers.organization_id')
                    ->orWhere(function (Builder $query): void {
                        $query->whereNull(
                            'organizations.deleted_at'
                        )
                        ->whereIn(
                            'organizations.status',
                            ['pending', 'active']
                        );
                    });
            })
            ->select([
                'customers.public_id',
                'customers.customer_number',
                'customers.customer_type',
                'customers.organization_id',
                'customers.status',
                'organizations.public_id as organization_public_id',
                'organizations.legal_name',
                'organizations.status as organization_status',
                'organizations.verification_status',
            ])
            ->orderBy('customers.id')
            ->get();

        $workspaces = [];

        foreach ($customers as $customer) {
            $isOrganization =
                $customer->organization_id !== null;

            $membershipRole = $isOrganization
                ? $this->membershipRole(
                    $actor,
                    $customer->organization_id
                )
                : null;

            if ($isOrganization && $membershipRole === null) {
                continue;
            }

            $workspaces[] = [
                'key' => 'customer:' . $customer->public_id,

                'type' => WorkspaceType::Customer->value,

                'label_ar' =>
                    WorkspaceType::Customer->labelAr(),

                'label_en' =>
                    WorkspaceType::Customer->labelEn(),

                'public_id' => $customer->public_id,

                'reference_number' =>
                    $customer->customer_number,

                'owner_type' => $isOrganization
                    ? 'organization'
                    : 'individual',

                'name' => $isOrganization
                    ? $customer->legal_name
                    : $actor->name,

                'organization_public_id' =>
                    $customer->organization_public_id,

                'membership_role' => $membershipRole,

                'status' => $customer->status,

                'operational' => !$isOrganization
                    || (
                        $customer->organization_status === 'active'
                        && $customer->verification_status === 'verified'
                    ),

                'activities' => [],
            ];
        }

        return $workspaces;
    }

    private function partnerWorkspaces(
        User $actor
    ): array {
        $partners = DB::table('partners as partners')
            ->leftJoin(
                'organizations as organizations',
                'organizations.id',
                '=',
                'partners.organization_id'
            )
            ->whereIn(
                'partners.status',
                ['pending', 'active']
            )
            ->where(function (Builder $query) use ($actor): void {
                $query->where(
                    'partners.user_id',
                    $actor->id
                )
                ->orWhereExists(
                    function (Builder $query) use ($actor): void {
                        $query->selectRaw('1')
                            ->from('organization_members')
                            ->whereColumn(
                                'organization_members.organization_id',
                                'partners.organization_id'
                            )
                            ->where(
                                'organization_members.user_id',
                                $actor->id
                            )
                            ->where(
                                'organization_members.status',
                                'active'
                            )
                            ->whereNull(
                                'organization_members.left_at'
                            );
                    }
                );
            })
            ->where(function (Builder $query): void {
                $query->whereNull('partners.organization_id')
                    ->orWhere(function (Builder $query): void {
                        $query->whereNull(
                            'organizations.deleted_at'
                        )
                        ->whereIn(
                            'organizations.status',
                            ['pending', 'active']
                        );
                    });
            })
            ->select([
                'partners.id',
                'partners.public_id',
                'partners.partner_number',
                'partners.partner_type',
                'partners.organization_id',
                'partners.status',
                'partners.verification_status',
                'organizations.public_id as organization_public_id',
                'organizations.legal_name',
                'organizations.status as organization_status',
                'organizations.verification_status as organization_verification_status',
            ])
            ->orderBy('partners.id')
            ->get();

        $workspaces = [];

        foreach ($partners as $partner) {
            $isOrganization =
                $partner->organization_id !== null;

            $membershipRole = $isOrganization
                ? $this->membershipRole(
                    $actor,
                    $partner->organization_id
                )
                : null;

            if ($isOrganization && $membershipRole === null) {
                continue;
            }

            $operational =
                $partner->status === 'active'
                && $partner->verification_status === 'verified'
                && (
                    !$isOrganization
                    || (
                        $partner->organization_status === 'active'
                        && $partner->organization_verification_status === 'verified'
                    )
                );

            $workspaces[] = [
                'key' => 'partner:' . $partner->public_id,

                'type' => WorkspaceType::Partner->value,

                'label_ar' =>
                    WorkspaceType::Partner->labelAr(),

                'label_en' =>
                    WorkspaceType::Partner->labelEn(),

                'public_id' => $partner->public_id,

                'reference_number' =>
                    $partner->partner_number,

                'owner_type' => $isOrganization
                    ? 'organization'
                    : 'individual',

                'name' => $isOrganization
                    ? $partner->legal_name
                    : $actor->name,

                'organization_public_id' =>
                    $partner->organization_public_id,

                'membership_role' => $membershipRole,

                'status' => $partner->status,

                'verification_status' =>
                    $partner->verification_status,

                'organization_status' =>
                    $partner->organization_status,

                'organization_verification_status' =>
                    $partner->organization_verification_status,

                'operational' => $operational,

                'activities' => $this->partnerActivities(
                    $partner->id,
                    $operational
                ),
            ];
        }

        return $workspaces;
    }

    private function partnerActivities(
        int $partnerId,
        bool $partnerOperational
    ): array {
        $activities = DB::table(
            'partner_activities as partner_activity'
        )
            ->join(
                'activities',
                'activities.id',
                '=',
                'partner_activity.activity_id'
            )
            ->where(
                'partner_activity.partner_id',
                $partnerId
            )
            ->where('activities.is_active', true)
            ->select([
                'partner_activity.public_id',
                'partner_activity.status',
                'partner_activity.verification_status',
                'partner_activity.approval_status',
                'partner_activity.license_expires_at',
                'partner_activity.suspended_at',
                'activities.code',
                'activities.name_ar',
                'activities.name_en',
            ])
            ->orderBy('activities.code')
            ->get();

        $result = [];

        foreach ($activities as $activity) {
            $requiresLicense = in_array(
                $activity->code,
                [
                    'supplier',
                    'nursery',
                    'service_provider',
                ],
                true
            );

            $validLicense =
                (!$requiresLicense
                    || $activity->license_expires_at !== null)
                && (
                    $activity->license_expires_at === null
                    || substr(
                        (string) $activity->license_expires_at,
                        0,
                        10
                    ) >= now()->toDateString()
                );

            $result[] = [
                'public_id' => $activity->public_id,

                'code' => $activity->code,

                'name_ar' => $activity->name_ar,

                'name_en' => $activity->name_en,

                'status' => $activity->status,

                'verification_status' =>
                    $activity->verification_status,

                'approval_status' =>
                    $activity->approval_status,

                'license_expires_at' =>
                    $activity->license_expires_at,

                'operational' =>
                    $partnerOperational
                    && $activity->status === 'active'
                    && $activity->verification_status === 'verified'
                    && $activity->approval_status === 'approved'
                    && $activity->suspended_at === null
                    && $validLicense,
            ];
        }

        return $result;
    }

    private function administrativeWorkspaces(
        User $actor
    ): array {
        if (
            !$actor->hasAnyRole(['admin', 'super_admin'])
            || !$actor->can('dashboard.admin')
        ) {
            return [];
        }

        return [
            [
                'key' => 'admin:global',

                'type' => WorkspaceType::Admin->value,

                'label_ar' =>
                    WorkspaceType::Admin->labelAr(),

                'label_en' =>
                    WorkspaceType::Admin->labelEn(),

                'public_id' => null,

                'owner_type' => 'platform',

                'name' => 'KHADRA',

                'status' => 'active',

                'operational' =>
                    $actor->securitySetting
                        ?->hasTwoFactorEnabled() === true,

                'requires_two_factor' => true,

                'activities' => [],
            ],
        ];
    }

    private function membershipRole(
        User $actor,
        int $organizationId
    ): ?string {
        return DB::table('organization_members')
            ->where('organization_id', $organizationId)
            ->where('user_id', $actor->id)
            ->where('status', 'active')
            ->whereNull('left_at')
            ->value('membership_role');
    }
}