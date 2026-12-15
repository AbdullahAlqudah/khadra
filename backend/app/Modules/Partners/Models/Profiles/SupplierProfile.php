<?php

namespace App\Modules\Partners\Models\Profiles;

use App\Modules\Partners\Models\PartnerActivity;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierProfile extends BaseModel
{
    protected $table = 'supplier_profiles';

    protected $fillable = [
        'supplier_type',
        'description_ar',
        'description_en',
        'default_lead_time_days',
        'default_payment_term_days',
        'supports_wholesale',
        'supports_import',
        'provides_delivery',
    ];

    protected function casts(): array
    {
        return [
            'default_lead_time_days' => 'integer',
            'default_payment_term_days' => 'integer',
            'supports_wholesale' => 'boolean',
            'supports_import' => 'boolean',
            'provides_delivery' => 'boolean',
        ];
    }

    public function partnerActivity(): BelongsTo
    {
        return $this->belongsTo(
            PartnerActivity::class
        );
    }

    public function isLocal(): bool
    {
        return $this->supplier_type === 'local';
    }

    public function isInternational(): bool
    {
        return $this->supplier_type === 'international';
    }

    public function supportsWholesale(): bool
    {
        return (bool) $this->supports_wholesale;
    }

    public function supportsImport(): bool
    {
        return (bool) $this->supports_import;
    }

    public function providesDelivery(): bool
    {
        return (bool) $this->provides_delivery;
    }

    public function hasPaymentTerms(): bool
    {
        return $this->default_payment_term_days > 0;
    }

    public function hasValidActivity(): bool
    {
        return $this->partnerActivity?->activity?->code
            === 'supplier';
    }

    public function isOperational(): bool
    {
        return $this->hasValidActivity()
            && ($this->partnerActivity?->canOperate() ?? false);
    }
}