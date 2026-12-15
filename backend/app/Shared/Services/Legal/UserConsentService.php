<?php

namespace App\Shared\Services\Legal;

use App\Models\User;
use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserConsentService
{
    public function __construct(
        private readonly LegalPolicyService $policies,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function pending(User $actor): array
    {
        $pending = [];

        foreach ($this->policies->currentVersions() as $version) {
            if (!(bool) $version->requires_acceptance) {
                continue;
            }

            if ($this->hasAccepted($actor, $version)) {
                continue;
            }

            $pending[] = [
                'public_id' => $version->public_id,
                'code' => $version->code,
                'name_ar' => $version->name_ar,
                'name_en' => $version->name_en,
                'version' => $version->version,
                'requires_reacceptance' =>
                    (bool) $version->requires_reacceptance,
            ];
        }

        return $pending;
    }

    public function hasAccepted(
        User $actor,
        object $version
    ): bool {
        $query = DB::table('user_consents as consents')
            ->join(
                'legal_policy_versions as versions',
                'versions.id',
                '=',
                'consents.legal_policy_version_id'
            )
            ->where('consents.user_id', $actor->id)
            ->where('consents.purpose', 'policy_acceptance')
            ->where(
                'versions.legal_policy_id',
                $version->legal_policy_id
            );

        if ((bool) $version->requires_reacceptance) {
            $query->where(
                'consents.legal_policy_version_id',
                $version->id
            );
        } else {
            $query->where(
                'versions.effective_from',
                '<=',
                $version->effective_from
            );
        }

        $latest = $query
            ->orderByDesc('consents.recorded_at')
            ->orderByDesc('consents.id')
            ->select('consents.decision')
            ->first();

        return $latest?->decision === 'accepted';
    }

    public function record(
        Request $request,
        User $actor,
        string $publicId,
        string $language,
        string $checksum,
        string $decision
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publicId,
            $language,
            $checksum,
            $decision
        ): array {
            $actor = User::query()
                ->whereKey($actor->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $actor->isActive()
                && $actor->email_verified_at !== null
                && $this->sessionSecurity->isValid(
                    $request,
                    $actor
                ),
                403
            );

            if (!in_array(
                $decision,
                ['accepted', 'declined'],
                true
            )) {
                throw ValidationException::withMessages([
                    'decision' => 'Invalid consent decision.',
                ]);
            }

            $snapshot = DB::table('legal_policy_versions')
                ->where('public_id', $publicId)
                ->first();

            abort_unless($snapshot, 404);

            DB::table('legal_policies')
                ->where('id', $snapshot->legal_policy_id)
                ->lockForUpdate()
                ->first();

            $version = $this->policies->currentVersions()
                ->firstWhere('public_id', $publicId);

            if (!$version) {
                throw ValidationException::withMessages([
                    'policy' =>
                        'This policy version is no longer current.',
                ]);
            }

            $translation = $this->policies->translation(
                $version->id,
                $language
            );

            abort_unless($translation, 404);

            if (
                !hash_equals(
                    (string) $translation->content_checksum,
                    $checksum
                )
                || !hash_equals(
                    hash('sha256', $translation->content),
                    $checksum
                )
            ) {
                throw ValidationException::withMessages([
                    'content_checksum' =>
                        'Policy content has changed. Reload it.',
                ]);
            }

            $latest = DB::table('user_consents')
                ->where('user_id', $actor->id)
                ->where(
                    'legal_policy_version_id',
                    $version->id
                )
                ->where('purpose', 'policy_acceptance')
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->first();

            if (
                $latest
                && $latest->decision === $decision
                && (int) $latest->language_id
                    === (int) $translation->language_id
            ) {
                return [
                    'public_id' => $latest->public_id,
                    'decision' => $latest->decision,
                    'recorded_at' => $latest->recorded_at,
                ];
            }

            $consentPublicId = (string) Str::ulid();
            $recordedAt = now();

            DB::table('user_consents')->insert([
                'public_id' => $consentPublicId,
                'user_id' => $actor->id,
                'legal_policy_version_id' => $version->id,
                'language_id' => $translation->language_id,
                'purpose' => 'policy_acceptance',
                'decision' => $decision,
                'source' => 'web',
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit(
                    (string) $request->userAgent(),
                    1000,
                    ''
                ),
                'recorded_at' => $recordedAt,
            ]);

            $this->securityEvents->record(
                $request,
                'legal.policy.' . $decision,
                'info',
                'success',
                $actor
            );

            return [
                'public_id' => $consentPublicId,
                'policy_public_id' => $version->public_id,
                'decision' => $decision,
                'recorded_at' => $recordedAt,
            ];

        }, 3);
    }

    public function history(
        User $actor
    ): LengthAwarePaginator {
        return DB::table('user_consents as consents')
            ->join(
                'legal_policy_versions as versions',
                'versions.id',
                '=',
                'consents.legal_policy_version_id'
            )
            ->join(
                'legal_policies as policies',
                'policies.id',
                '=',
                'versions.legal_policy_id'
            )
            ->join(
                'languages',
                'languages.id',
                '=',
                'consents.language_id'
            )
            ->where('consents.user_id', $actor->id)
            ->select([
                'consents.public_id',
                'versions.public_id as policy_version_public_id',
                'policies.code',
                'policies.name_ar',
                'policies.name_en',
                'versions.version',
                'languages.code as language',
                'consents.purpose',
                'consents.decision',
                'consents.source',
                'consents.recorded_at',
            ])
            ->orderByDesc('consents.recorded_at')
            ->orderByDesc('consents.id')
            ->paginate(20);
    }
}