<?php

namespace App\Shared\Services\Legal;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LegalPolicyService
{
    public function currentVersions(): Collection
    {
        $now = now();

        return DB::table('legal_policy_versions as versions')
            ->join(
                'legal_policies as policies',
                'policies.id',
                '=',
                'versions.legal_policy_id'
            )
            ->where('policies.is_active', true)
            ->where('versions.status', 'published')
            ->where('versions.published_at', '<=', $now)
            ->where('versions.effective_from', '<=', $now)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('versions.effective_until')
                    ->orWhere(
                        'versions.effective_until',
                        '>',
                        $now
                    );
            })
            ->select([
                'versions.id',
                'versions.public_id',
                'versions.legal_policy_id',
                'versions.version',
                'versions.requires_reacceptance',
                'versions.published_at',
                'versions.effective_from',
                'versions.effective_until',
                'policies.code',
                'policies.name_ar',
                'policies.name_en',
                'policies.policy_type',
                'policies.requires_acceptance',
            ])
            ->orderByDesc('versions.effective_from')
            ->orderByDesc('versions.id')
            ->get()
            ->unique('legal_policy_id')
            ->values();
    }

    public function current(string $language = 'ar'): array
    {
        return $this->currentVersions()
            ->map(function (object $version) use ($language): array {
                return $this->present($version, $language);
            })
            ->all();
    }

    public function show(
        string $code,
        string $language = 'ar'
    ): array {
        $version = $this->currentVersions()
            ->firstWhere('code', $code);

        abort_unless($version, 404);

        return $this->present($version, $language);
    }

    public function translation(
        int $versionId,
        string $language
    ): ?object {
        return DB::table(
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
                $versionId
            )
            ->where('languages.code', $language)
            ->where('languages.is_active', true)
            ->select([
                'translations.language_id',
                'translations.title',
                'translations.content',
                'translations.content_checksum',
                'languages.code as language',
            ])
            ->first();
    }

    private function present(
        object $version,
        string $language
    ): array {
        $translation = $this->translation(
            $version->id,
            $language
        );

        abort_unless(
            $translation,
            404,
            'Policy translation is unavailable.'
        );

        return [
            'public_id' => $version->public_id,
            'code' => $version->code,
            'policy_type' => $version->policy_type,
            'version' => $version->version,
            'language' => $translation->language,
            'title' => $translation->title,
            'content' => $translation->content,
            'content_checksum' =>
                $translation->content_checksum,
            'requires_acceptance' =>
                (bool) $version->requires_acceptance,
            'requires_reacceptance' =>
                (bool) $version->requires_reacceptance,
            'published_at' => $version->published_at,
            'effective_from' => $version->effective_from,
            'effective_until' => $version->effective_until,
        ];
    }
}