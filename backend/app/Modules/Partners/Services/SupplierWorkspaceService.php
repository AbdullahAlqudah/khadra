<?php

namespace App\Modules\Partners\Services;

use App\Models\User;
use App\Modules\Partners\Models\Profiles\SupplierProfile;
use App\Shared\Services\Authorization\WorkspaceContextService;
use Illuminate\Support\Facades\DB;

class SupplierWorkspaceService
{
    public function __construct(
        private readonly WorkspaceContextService $context
    ) {}

    public function resolve(
        User $actor,
        string $workspaceKey
    ): SupplierProfile {
        $workspace = $this->context->resolve(
            $actor,
            $workspaceKey,
            'partner',
            true
        );

        abort_unless(
            SupplierWorkspacePolicy::allows($workspace),
            403,
            'Supplier management is unavailable.'
        );

        $activityIds = collect($workspace['activities'])
            ->filter(fn ($activity) =>
                $activity['code'] === 'supplier'
                && $activity['operational'] === true
            )
            ->pluck('public_id')
            ->all();

        $ids = DB::table('partner_activities')
            ->whereIn('public_id', $activityIds)
            ->pluck('id');

        $profiles = SupplierProfile::query()
            ->whereIn('partner_activity_id', $ids)
            ->get();

        abort_unless(
            $profiles->count() === 1,
            409,
            'A unique supplier profile is required.'
        );

        $profile = $profiles->first();

        abort_unless(
            $profile->isOperational(),
            403,
            'Supplier activity is not operational.'
        );

        return $profile;
    }
}