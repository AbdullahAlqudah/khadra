<?php

namespace App\Modules\Partners\Models\Profiles;

use App\Modules\Partners\Models\PartnerActivity;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NurseryProfile extends BaseModel
{
    protected $table = 'nursery_profiles';

    protected $fillable = [
        'description_ar',
        'description_en',
        'produces_plants',
        'sells_retail',
        'sells_wholesale',
        'supports_custom_production',
        'provides_delivery',
        'allows_customer_visits',
    ];

    protected function casts(): array
    {
        return [
            'produces_plants' => 'boolean',
            'sells_retail' => 'boolean',
            'sells_wholesale' => 'boolean',
            'supports_custom_production' => 'boolean',
            'provides_delivery' => 'boolean',
            'allows_customer_visits' => 'boolean',
        ];
    }

    public function partnerActivity(): BelongsTo
    {
        return $this->belongsTo(
            PartnerActivity::class
        );
    }

    public function producesPlants(): bool
    {
        return (bool) $this->produces_plants;
    }

    public function sellsRetail(): bool
    {
        return (bool) $this->sells_retail;
    }

    public function sellsWholesale(): bool
    {
        return (bool) $this->sells_wholesale;
    }

    public function supportsCustomProduction(): bool
    {
        return (bool) $this->supports_custom_production;
    }

    public function providesDelivery(): bool
    {
        return (bool) $this->provides_delivery;
    }

    public function allowsCustomerVisits(): bool
    {
        return (bool) $this->allows_customer_visits;
    }

    public function hasValidActivity(): bool
    {
        return $this->partnerActivity?->activity?->code
            === 'nursery';
    }

    public function isOperational(): bool
    {
        return $this->hasValidActivity()
            && ($this->partnerActivity?->canOperate() ?? false);
    }

    public function canAcceptCustomProduction(): bool
    {
        return $this->isOperational()
            && $this->producesPlants()
            && $this->supportsCustomProduction();
    }
}