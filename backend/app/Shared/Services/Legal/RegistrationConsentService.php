<?php

namespace App\Shared\Services\Legal;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationConsentService
{
    public function __construct(
        private readonly LegalPolicyService $policies
    ) {}

    public function record(
        Request $request,
        User $user,
        array $consents
    ): void {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException(
                'Registration consent requires a transaction.'
            );
        }

        DB::table('legal_policies')
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $requiredPolicies = $this->policies
            ->currentVersions()
            ->filter(
                fn (object $version): bool =>
                    (bool) $version->requires_acceptance
            );

        $submitted = collect($consents)
            ->keyBy('policy_public_id');

        if ($submitted->count() !== count($consents)) {
            throw ValidationException::withMessages([
                'consents' => 'Duplicate policy consent.',
            ]);
        }

        $requiredIds = $requiredPolicies
            ->pluck('public_id')
            ->all();

        if (array_diff(
            $submitted->keys()->all(),
            $requiredIds
        )) {
            throw ValidationException::withMessages([
                'consents' =>
                    'Unknown or outdated policy version.',
            ]);
        }

        foreach ($requiredPolicies as $version) {
            $consent = $submitted->get(
                $version->public_id
            );

            if (
                !$consent
                || ($consent['decision'] ?? null)
                    !== 'accepted'
            ) {
                throw ValidationException::withMessages([
                    'consents' =>
                        'All required policies must be accepted.',
                ]);
            }

            $translation = $this->policies->translation(
                $version->id,
                $consent['language']
            );

            if (
                !$translation
                || !hash_equals(
                    $translation->content_checksum,
                    $consent['content_checksum']
                )
                || !hash_equals(
                    hash('sha256', $translation->content),
                    $consent['content_checksum']
                )
            ) {
                throw ValidationException::withMessages([
                    'consents' =>
                        'Policy content has changed. Reload the policy.',
                ]);
            }

            DB::table('user_consents')->insert([
                'public_id' => (string) Str::ulid(),
                'user_id' => $user->id,
                'legal_policy_version_id' => $version->id,
                'language_id' => $translation->language_id,
                'purpose' => 'policy_acceptance',
                'decision' => 'accepted',
                'source' => 'web',
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit(
                    (string) $request->userAgent(),
                    1000,
                    ''
                ),
                'recorded_at' => now(),
            ]);
        }
    }
}