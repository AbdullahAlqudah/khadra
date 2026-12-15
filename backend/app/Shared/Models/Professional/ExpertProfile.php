<?php

namespace App\Shared\Models\Professional;

use App\Models\User;
use App\Modules\Identity\Verification\Services\ExpertEligibilityService;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use App\Shared\Traits\HasMedia;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExpertProfile extends BaseModel
{
    use HasPublicId;
    use HasMedia;

    protected $table = 'expert_profiles';

    protected $fillable = [
        'professional_title_ar',
        'professional_title_en',
        'bio_ar',
        'bio_en',
        'years_of_experience',
        'offers_online_consultations',
        'offers_field_consultations',
    ];

    protected function casts(): array
    {
        return [
            'years_of_experience' => 'integer',
            'offers_online_consultations' => 'boolean',
            'offers_field_consultations' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expertSpecializations(): HasMany
    {
        return $this->hasMany(
            ExpertSpecialization::class
        );
    }

    public function specializations(): BelongsToMany
    {
        return $this->belongsToMany(
            Specialization::class,
            'expert_specializations',
            'expert_profile_id',
            'specialization_id'
        )
            ->withPivot([
                'id',
                'is_primary',
            ])
            ->withTimestamps();
    }

    public function activeSpecializations(): BelongsToMany
    {
        return $this->specializations()
            ->where(
                'specializations.is_active',
                true
            );
    }

    public function primarySpecialization(): HasOne
    {
        return $this->hasOne(
            ExpertSpecialization::class
        )
            ->where('is_primary', true);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }

    public function isPublic(): bool
    {
        return (bool) $this->is_public;
    }

    public function offersOnlineConsultations(): bool
    {
        return (bool) $this->offers_online_consultations;
    }

    public function offersFieldConsultations(): bool
    {
        return (bool) $this->offers_field_consultations;
    }

    public function hasActiveSpecializations(): bool
    {
        return $this->activeSpecializations()->exists();
    }

    public function isOperational(): bool
    {
        $user = $this->user;

        return $user !== null
            && $this->isActive()
            && $this->isVerified()
            && app(ExpertEligibilityService::class)
                ->isEligible($user);
    }

    public function canAppearInDirectory(): bool
    {
        $user = $this->user;

        return $user !== null
            && $this->isPublic()
            && $this->isActive()
            && $this->isVerified()
            && app(ExpertEligibilityService::class)
                ->canPublish($user);
    }

    public function canOfferOnlineConsultations(): bool
    {
        $user = $this->user;

        return $user !== null
            && $this->isActive()
            && $this->isVerified()
            && $this->isPublic()
            && $this->offersOnlineConsultations()
            && app(ExpertEligibilityService::class)
                ->canOfferOnlineConsultations($user);
    }

    public function canOfferFieldConsultations(): bool
    {
        $user = $this->user;

        return $user !== null
            && $this->isActive()
            && $this->isVerified()
            && $this->isPublic()
            && $this->offersFieldConsultations()
            && app(ExpertEligibilityService::class)
                ->canOfferFieldConsultations($user);
    }
}
