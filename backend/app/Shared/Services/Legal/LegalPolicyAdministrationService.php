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

class LegalPolicyAdministrationService
{
    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function index(): LengthAwarePaginator
    {
        return DB::table('legal_policies')
            ->select([
                'code',
                'name_ar',
                'name_en',
                'policy_type',
                'requires_acceptance',
                'is_active',
                'created_at',
                'updated_at',
            ])
            ->orderBy('code')
            ->paginate(20);
    }

    public function show(string $code): array
    {
        $policy = DB::table('legal_policies')
            ->where('code', $code)
            ->first();

        abort_unless($policy, 404);

        $versions = DB::table('legal_policy_versions')
            ->where('legal_policy_id', $policy->id)
            ->orderByDesc('id')
            ->get();

        $result = [];

        foreach ($versions as $version) {
            $translations = DB::table(
                'legal_policy_version_translations as translations'
            )
                ->join(
                    'languages',
                    'languages.id',
                    '=',
                    'translations.language_id'
                )
                ->where(
                    'translations.legal_policy_version_id',
                    $version->id
                )
                ->select([
                    'languages.code as language',
                    'translations.title',
                    'translations.content',
                    'translations.content_checksum',
                ])
                ->get();

            $result[] = [
                'public_id' => $version->public_id,
                'version' => $version->version,
                'status' => $version->status,
                'requires_reacceptance' =>
                    (bool) $version->requires_reacceptance,
                'published_at' => $version->published_at,
                'effective_from' => $version->effective_from,
                'effective_until' => $version->effective_until,
                'translations' => $translations,
            ];
        }

        return [
            'code' => $policy->code,
            'name_ar' => $policy->name_ar,
            'name_en' => $policy->name_en,
            'policy_type' => $policy->policy_type,
            'requires_acceptance' =>
                (bool) $policy->requires_acceptance,
            'is_active' => (bool) $policy->is_active,
            'versions' => $result,
        ];
    }

    public function store(
        Request $request,
        User $actor,
        array $data
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $data
        ): array {
            $actor = $this->authorizeActor(
                $request,
                $actor
            );

            $policy = DB::table('legal_policies')
                ->where('code', $data['code'])
                ->lockForUpdate()
                ->first();

            if (!$policy) {
                $policyId = DB::table('legal_policies')
                    ->insertGetId([
                        'code' => $data['code'],
                        'name_ar' => $data['name_ar'],
                        'name_en' => $data['name_en'],
                        'policy_type' => $data['policy_type'],
                        'requires_acceptance' =>
                            $data['requires_acceptance'],
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
            } else {
                $policyId = $policy->id;

                if (
                    $policy->policy_type !== $data['policy_type']
                    || (bool) $policy->requires_acceptance
                        !== (bool) $data['requires_acceptance']
                ) {
                    throw ValidationException::withMessages([
                        'policy' =>
                            'Existing policy settings cannot be changed.',
                    ]);
                }
            }

            $draftExists = DB::table('legal_policy_versions')
                ->where('legal_policy_id', $policyId)
                ->where('status', 'draft')
                ->exists();

            if ($draftExists) {
                throw ValidationException::withMessages([
                    'policy' =>
                        'A draft version already exists.',
                ]);
            }

            $nextVersion = DB::table('legal_policy_versions')
                ->where('legal_policy_id', $policyId)
                ->count() + 1;

            $publicId = (string) Str::ulid();

            $versionId = DB::table('legal_policy_versions')
                ->insertGetId([
                    'public_id' => $publicId,
                    'legal_policy_id' => $policyId,
                    'version' => (string) $nextVersion,
                    'status' => 'draft',
                    'requires_reacceptance' =>
                        $data['requires_reacceptance'],
                    'published_by_user_id' => null,
                    'published_at' => null,
                    'effective_from' => now(),
                    'effective_until' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            foreach (['ar', 'en'] as $languageCode) {
                $language = DB::table('languages')
                    ->where('code', $languageCode)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                abort_unless(
                    $language,
                    422,
                    'Required language is unavailable.'
                );

                $translation =
                    $data['translations'][$languageCode];

                DB::table(
                    'legal_policy_version_translations'
                )->insert([
                    'legal_policy_version_id' => $versionId,
                    'language_id' => $language->id,
                    'title' => $translation['title'],
                    'content' => $translation['content'],
                    'content_checksum' => hash(
                        'sha256',
                        $translation['content']
                    ),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->securityEvents->record(
                $request,
                'legal.policy.draft.created',
                'info',
                'success',
                $actor
            );

            return [
                'public_id' => $publicId,
                'code' => $data['code'],
                'version' => (string) $nextVersion,
                'status' => 'draft',
            ];

        }, 3);
    }

    public function publish(
        Request $request,
        User $actor,
        string $publicId
    ): array {
        return DB::transaction(function () use (
            $request,
            $actor,
            $publicId
        ): array {
            $actor = $this->authorizeActor(
                $request,
                $actor
            );

            $snapshot = DB::table('legal_policy_versions')
                ->where('public_id', $publicId)
                ->first();

            abort_unless($snapshot, 404);

            $policy = DB::table('legal_policies')
                ->where('id', $snapshot->legal_policy_id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            abort_unless($policy, 404);

            $version = DB::table('legal_policy_versions')
                ->where('id', $snapshot->id)
                ->lockForUpdate()
                ->first();

            abort_unless($version, 404);

            if ($version->status !== 'draft') {
                throw ValidationException::withMessages([
                    'version' =>
                        'Only draft versions can be published.',
                ]);
            }

            $translations = DB::table(
                'legal_policy_version_translations as translations'
            )
                ->join(
                    'languages',
                    'languages.id',
                    '=',
                    'translations.language_id'
                )
                ->where(
                    'translations.legal_policy_version_id',
                    $version->id
                )
                ->where('languages.is_active', true)
                ->select([
                    'languages.code',
                    'translations.content',
                    'translations.content_checksum',
                ])
                ->lockForUpdate()
                ->get();

            foreach (['ar', 'en'] as $languageCode) {
                $translation = $translations
                    ->firstWhere('code', $languageCode);

                abort_unless(
                    $translation
                    && filled($translation->content)
                    && hash_equals(
                        $translation->content_checksum,
                        hash('sha256', $translation->content)
                    ),
                    422,
                    'Policy translation is missing or invalid.'
                );
            }

            $now = now();

            DB::table('legal_policy_versions')
                ->where('legal_policy_id', $policy->id)
                ->where('status', 'published')
                ->whereNull('effective_until')
                ->update([
                    'effective_until' => $now,
                    'updated_at' => $now,
                ]);

            DB::table('legal_policy_versions')
                ->where('id', $version->id)
                ->update([
                    'status' => 'published',
                    'published_by_user_id' => $actor->id,
                    'published_at' => $now,
                    'effective_from' => $now,
                    'effective_until' => null,
                    'updated_at' => $now,
                ]);

            $this->securityEvents->record(
                $request,
                'legal.policy.published',
                'high',
                'success',
                $actor
            );

            return [
                'public_id' => $version->public_id,
                'code' => $policy->code,
                'version' => $version->version,
                'status' => 'published',
                'effective_from' => $now,
            ];

        }, 3);
    }

    private function authorizeActor(
        Request $request,
        User $actor
    ): User {
        $actor = User::query()
            ->whereKey($actor->id)
            ->lockForUpdate()
            ->firstOrFail();

        abort_unless(
            $actor->isActive()
            && $actor->email_verified_at !== null
            && $actor->hasRole('super_admin')
            && $actor->securitySetting
                ?->hasTwoFactorEnabled() === true
            && $this->sessionSecurity->isValid(
                $request,
                $actor
            ),
            403
        );

        return $actor;
    }
}