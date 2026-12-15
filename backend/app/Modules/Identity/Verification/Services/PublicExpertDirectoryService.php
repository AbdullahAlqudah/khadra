<?php

namespace App\Modules\Identity\Verification\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PublicExpertDirectoryService
{
    public function __construct(
        private readonly ExpertEligibilityService $eligibility
    ) {}

    private function eligibleProfiles(): Builder
    {
        $qualifications = $this->eligibility
            ->verifiedQualifications()
            ->selectRaw('1')
            ->whereColumn(
                'qualifications.user_id',
                'profiles.user_id'
            );

        return DB::table('expert_profiles as profiles')
            ->join('users', 'users.id', '=', 'profiles.user_id')
            ->where('profiles.status', 'active')
            ->where('profiles.verification_status', 'verified')
            ->where('profiles.is_public', true)
            ->where('users.status', 'active')
            ->whereNotNull('users.email_verified_at')
            ->whereNull('users.deleted_at')
            ->whereExists($qualifications)
            ->whereExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('expert_specializations as links')
                    ->join(
                        'specializations as specs',
                        'specs.id',
                        '=',
                        'links.specialization_id'
                    )
                    ->whereColumn(
                        'links.expert_profile_id',
                        'profiles.id'
                    )
                    ->where('links.is_primary', true)
                    ->where('specs.is_active', true);
            });
    }

    private function columns(): array
    {
        return [
            'profiles.id as profile_id',
            'profiles.public_id',
            'users.name',
            'profiles.professional_title_ar',
            'profiles.professional_title_en',
            'profiles.bio_ar',
            'profiles.bio_en',
            'profiles.years_of_experience',
            'profiles.offers_online_consultations',
            'profiles.offers_field_consultations',
        ];
    }

    public function index(array $filters): array
    {
        $query = $this->eligibleProfiles();

        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $escaped = str_replace(
                ['!', '%', '_'],
                ['!!', '!%', '!_'],
                $search
            );

            $pattern = '%' . $escaped . '%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("users.name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw(
                        "profiles.professional_title_ar LIKE ? ESCAPE '!'",
                        [$pattern]
                    )
                    ->orWhereRaw(
                        "profiles.professional_title_en LIKE ? ESCAPE '!'",
                        [$pattern]
                    )
                    ->orWhereExists(function (Builder $specs) use ($pattern): void {
                        $specs->selectRaw('1')
                            ->from('expert_specializations as links')
                            ->join(
                                'specializations as specs',
                                'specs.id',
                                '=',
                                'links.specialization_id'
                            )
                            ->whereColumn(
                                'links.expert_profile_id',
                                'profiles.id'
                            )
                            ->where('specs.is_active', true)
                            ->where(function (Builder $names) use ($pattern): void {
                                $names->whereRaw(
                                    "specs.name_ar LIKE ? ESCAPE '!'",
                                    [$pattern]
                                )->orWhereRaw(
                                    "specs.name_en LIKE ? ESCAPE '!'",
                                    [$pattern]
                                );
                            });
                    });
            });
        }

        if (!empty($filters['specialization'])) {
            $query->whereExists(function (Builder $query) use ($filters): void {
                $query->selectRaw('1')
                    ->from('expert_specializations as links')
                    ->join(
                        'specializations as specs',
                        'specs.id',
                        '=',
                        'links.specialization_id'
                    )
                    ->whereColumn(
                        'links.expert_profile_id',
                        'profiles.id'
                    )
                    ->where('specs.is_active', true)
                    ->where('specs.code', $filters['specialization']);
            });
        }

        $mode = $filters['consultation'] ?? null;

        if ($mode === 'online') {
            $query->where('profiles.offers_online_consultations', true);
        }

        if ($mode === 'field') {
            $query->where('profiles.offers_field_consultations', true);
        }

        $paginator = $query
            ->select($this->columns())
            ->orderBy('profiles.id')
            ->paginate(
                (int) ($filters['per_page'] ?? 12),
                ['*'],
                'page',
                (int) ($filters['page'] ?? 1)
            );

        $paginator->setCollection(
            collect($this->serialize($paginator->items()))
        );

        return $paginator->toArray();
    }

    public function show(string $publicId): array
    {
        $profile = $this->eligibleProfiles()
            ->where('profiles.public_id', $publicId)
            ->select($this->columns())
            ->first();

        abort_unless($profile, 404);

        return $this->serialize([$profile])[0];
    }

    public function specializations(): array
    {
        return DB::table('specializations')
            ->where('is_active', true)
            ->select('code', 'name_ar', 'name_en')
            ->orderBy('name_en')
            ->orderBy('code')
            ->get()
            ->all();
    }

    private function serialize(array $profiles): array
    {
        if ($profiles === []) {
            return [];
        }

        $ids = array_map(
            fn ($profile) => $profile->profile_id,
            $profiles
        );

        $specializations = DB::table('expert_specializations as links')
            ->join(
                'specializations as specs',
                'specs.id',
                '=',
                'links.specialization_id'
            )
            ->whereIn('links.expert_profile_id', $ids)
            ->where('specs.is_active', true)
            ->select([
                'links.expert_profile_id',
                'links.is_primary',
                'specs.code',
                'specs.name_ar',
                'specs.name_en',
            ])
            ->orderByDesc('links.is_primary')
            ->orderBy('specs.code')
            ->get()
            ->groupBy('expert_profile_id');

        return array_map(function ($profile) use ($specializations): array {
            return [
                'public_id' => $profile->public_id,
                'name' => $profile->name,
                'professional_title_ar' => $profile->professional_title_ar,
                'professional_title_en' => $profile->professional_title_en,
                'bio_ar' => $profile->bio_ar,
                'bio_en' => $profile->bio_en,
                'years_of_experience' => (int) $profile->years_of_experience,
                'verified' => true,
                'offers_online_consultations' =>
                    (bool) $profile->offers_online_consultations,
                'offers_field_consultations' =>
                    (bool) $profile->offers_field_consultations,
                'specializations' => $specializations
                    ->get($profile->profile_id, collect())
                    ->map(fn ($item) => [
                        'code' => $item->code,
                        'name_ar' => $item->name_ar,
                        'name_en' => $item->name_en,
                        'is_primary' => (bool) $item->is_primary,
                    ])
                    ->values()
                    ->all(),
            ];
        }, $profiles);
    }
}