<?php

namespace App\Shared\Models\Reference;

use App\Modules\Identity\Models\UserPreference;
use App\Modules\Workforce\Models\EmployeeCompensation;
use App\Shared\Models\Approvals\ApprovalRequest;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Currency extends BaseModel
{
    protected $table = 'currencies';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'symbol',
        'decimal_places',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'decimal_places' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function userPreferences(): HasMany
    {
        return $this->hasMany(
            UserPreference::class
        );
    }

    public function employeeCompensations(): HasMany
    {
        return $this->hasMany(
            EmployeeCompensation::class
        );
    }

    public function approvalRequests(): HasMany
    {
        return $this->hasMany(
            ApprovalRequest::class
        );
    }

    public function pendingApprovalRequests(): HasMany
    {
        return $this->approvalRequests()
            ->where('status', 'pending');
    }

    public function approvedApprovalRequests(): HasMany
    {
        return $this->approvalRequests()
            ->where('status', 'approved');
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }
}