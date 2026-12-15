<?php

namespace App\Modules\Services\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceProviderEligibility
{
    public function scope(Builder $query): Builder
    {
        return $query->whereExists(function ($organization) {
            $organization->selectRaw('1')
                ->from('organizations')
                ->whereColumn(
                    'organizations.id',
                    'agricultural_services.organization_id'
                )
                ->where('organizations.status', 'active')
                ->where('organizations.verification_status', 'verified')
                ->whereNull('organizations.deleted_at');
        });
    }

    public function isEligible(int $organizationId): bool
    {
        return DB::table('organizations')
            ->where('id', $organizationId)
            ->where('status', 'active')
            ->where('verification_status', 'verified')
            ->whereNull('deleted_at')
            ->exists();
    }

    public function ensureEligible(int $organizationId): void
    {
        if (!$this->isEligible($organizationId)) {
            throw ValidationException::withMessages([
                'organization' =>
                    'The service provider must be active and verified.',
            ]);
        }
    }
}