<?php

namespace App\Modules\Partners\Models\Profiles;

use App\Modules\Partners\Models\PartnerActivity;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceProviderProfile extends BaseModel
{
    protected $table = 'service_provider_profiles';

    protected $fillable = [
        'description_ar',
        'description_en',
        'years_of_experience',
        'provides_on_site_services',
        'provides_remote_services',
        'supports_maintenance_contracts',
        'supports_custom_quotations',
        'supports_emergency_services',
    ];

    protected function casts(): array
    {
        return [
            'years_of_experience' => 'integer',
            'provides_on_site_services' => 'boolean',
            'provides_remote_services' => 'boolean',
            'supports_maintenance_contracts' => 'boolean',
            'supports_custom_quotations' => 'boolean',
            'supports_emergency_services' => 'boolean',
        ];
    }

    public function partnerActivity(): BelongsTo
    {
        return $this->belongsTo(
            PartnerActivity::class
        );
    }

    public function providesOnSiteServices(): bool
    {
        return (bool) $this->provides_on_site_services;
    }

    public function providesRemoteServices(): bool
    {
        return (bool) $this->provides_remote_services;
    }

    public function supportsMaintenanceContracts(): bool
    {
        return (bool) $this->supports_maintenance_contracts;
    }

    public function supportsCustomQuotations(): bool
    {
        return (bool) $this->supports_custom_quotations;
    }

    public function supportsEmergencyServices(): bool
    {
        return (bool) $this->supports_emergency_services;
    }

    public function hasValidActivity(): bool
    {
        return $this->partnerActivity?->activity?->code
            === 'service_provider';
    }

    public function isOperational(): bool
    {
        return $this->hasValidActivity()
            && ($this->partnerActivity?->canOperate() ?? false);
    }

    public function canOfferOnSiteServices(): bool
    {
        return $this->isOperational()
            && $this->providesOnSiteServices();
    }

    public function canOfferRemoteServices(): bool
    {
        return $this->isOperational()
            && $this->providesRemoteServices();
    }

    public function canOfferMaintenanceContracts(): bool
    {
        return $this->isOperational()
            && $this->supportsMaintenanceContracts();
    }

    public function canOfferCustomQuotations(): bool
    {
        return $this->isOperational()
            && $this->supportsCustomQuotations();
    }

    public function canOfferEmergencyServices(): bool
    {
        return $this->isOperational()
            && $this->supportsEmergencyServices();
    }
}