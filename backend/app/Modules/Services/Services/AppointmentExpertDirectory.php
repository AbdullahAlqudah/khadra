<?php

namespace App\Modules\Services\Services;

use App\Models\User;
use App\Modules\Services\Models\AgriculturalService;
use App\Modules\Services\Models\AgriculturalServiceRequest;
use App\Modules\Identity\Verification\Services\ExpertEligibilityService;
use Illuminate\Support\Facades\DB;

final class AppointmentExpertDirectory
{
    public function __construct(
        private readonly ExpertEligibilityService $eligibility
    ) {}

    public function list(
        User $actor,
        string $requestId,
        string $mode,
        ?string $search = null,
        int $page = 1
    ): array {
        abort_unless(
            $actor->hasRole('super_admin')
                && $actor->isActive()
                && $actor->hasVerifiedEmail(),
            403
        );

        abort_unless(
            in_array($mode, ['online', 'field'], true),
            422
        );

        $request = AgriculturalServiceRequest::query()
            ->where('public_id', $requestId)
            ->firstOrFail();

        abort_unless(
            $request->status === 'accepted',
            409
        );

        $provider = AgriculturalService::query()
            ->whereKey($request->agricultural_service_id)
            ->firstOrFail();

        $modeColumn = $mode === 'online'
            ? 'offers_online_consultations'
            : 'offers_field_consultations';

        $verified = $this->eligibility
            ->verifiedQualifications()
            ->selectRaw('1')
            ->whereColumn(
                'qualifications.user_id',
                'ep.user_id'
            );

        $query = DB::table('expert_profiles as ep')
            ->join('users as u', 'u.id', '=', 'ep.user_id')
            ->where('u.status', 'active')
            ->whereNotNull('u.email_verified_at')
            ->where('ep.status', 'active')
            ->where('ep.verification_status', 'verified')
            ->where('ep.is_public', true)
            ->where("ep.$modeColumn", true)
            ->where('ep.user_id', '!=', $request->user_id)
            ->whereExists($verified)
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('expert_specializations as es')
                    ->join(
                        'specializations as s',
                        's.id',
                        '=',
                        'es.specialization_id'
                    )
                    ->whereColumn(
                        'es.expert_profile_id',
                        'ep.id'
                    )
                    ->where('es.is_primary', true)
                    ->where('s.is_active', true);
            })
            ->whereExists(function ($query) use ($provider) {
                $query->selectRaw('1')
                    ->from('organization_members as om')
                    ->whereColumn('om.user_id', 'ep.user_id')
                    ->where(
                        'om.organization_id',
                        $provider->organization_id
                    )
                    ->where('om.status', 'active')
                    ->whereNotNull('om.joined_at')
                    ->whereNull('om.left_at');
            })
            ->when(
                $search !== null && $search !== '',
                function ($query) use ($search) {
                    $query->where(
                        'u.name',
                        'like',
                        '%' . $search . '%'
                    );
                }
            );

        $result = $query
            ->orderBy('u.name')
            ->orderBy('ep.id')
            ->paginate(
                30,
                [
                    'ep.public_id',
                    'u.name',
                ],
                'page',
                $page
            );

        return $result->toArray();
    }
}