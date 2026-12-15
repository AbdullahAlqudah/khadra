<?php

namespace App\Modules\Organizations\Models;

use App\Models\User;
use App\Modules\Customers\Models\Customer;
use App\Modules\Partners\Models\Partner;
use App\Modules\Workforce\Models\Department;
use App\Modules\Workforce\Models\Employee;
use App\Modules\Workforce\Models\Shift;
use App\Shared\Models\BaseModel;
use App\Shared\Models\Geography\Country;
use App\Shared\Models\Verification\VerificationRequest;
use App\Shared\Models\Approvals\ApprovalRequest;
use App\Shared\Traits\HasPublicId;
use App\Shared\Traits\HasMedia;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Shared\Traits\HasOrganizationAudit;

class Organization extends BaseModel
{
    use HasPublicId;
    use HasMedia;
    use SoftDeletes;
    use HasOrganizationAudit;

    protected $table = 'organizations';

    protected $fillable = [
        'legal_name',
        'commercial_name',
        'registration_number',
        'tax_number',
        'legal_structure',
        'country_id',
        'business_email',
        'business_phone',
        'organization_kind',
    ];

    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Geography Relationships
    |--------------------------------------------------------------------------
    */

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Membership Relationships
    |--------------------------------------------------------------------------
    */

    public function members(): HasMany
    {
        return $this->hasMany(
            OrganizationMember::class
        );
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'organization_members'
        )
            ->withPivot([
                'id',
                'status',
                'invited_by_user_id',
                'joined_at',
                'left_at',
            ])
            ->withTimestamps();
    }

    public function activeUsers(): BelongsToMany
    {
        return $this->users()
            ->wherePivot('status', 'active')
            ->wherePivotNotNull('joined_at')
            ->wherePivotNull('left_at');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(
            OrganizationInvitation::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Profile Relationships
    |--------------------------------------------------------------------------
    */

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function partner(): HasOne
    {
        return $this->hasOne(Partner::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Address & Branch Relationships
    |--------------------------------------------------------------------------
    */

    public function addresses(): HasMany
    {
        return $this->hasMany(
            OrganizationAddress::class
        );
    }

    public function activeAddresses(): HasMany
    {
        return $this->addresses()
            ->where('is_active', true);
    }

    public function defaultAddresses(): HasMany
    {
        return $this->activeAddresses()
            ->where('is_default', true);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function activeBranches(): HasMany
    {
        return $this->branches()
            ->where('status', 'active');
    }

    public function headquarters(): HasOne
    {
        return $this->hasOne(Branch::class)
            ->where('is_headquarters', true)
            ->where('status', 'active');
    }

    /*
    |--------------------------------------------------------------------------
    | Verification Relationships
    |--------------------------------------------------------------------------
    */

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(
            VerificationRequest::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Workforce Relationships
    |--------------------------------------------------------------------------
    */

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function activeDepartments(): HasMany
    {
        return $this->departments()
            ->where('is_active', true);
    }

    public function employees(): HasManyThrough
    {
        return $this->hasManyThrough(
            Employee::class,
            OrganizationMember::class,
            'organization_id',
            'organization_member_id',
            'id',
            'id'
        );
    }

    public function activeEmployees(): HasManyThrough
    {
        return $this->employees()
            ->where('employees.status', 'active')
            ->where('organization_members.status', 'active')
            ->whereNotNull('organization_members.joined_at')
            ->whereNull('organization_members.left_at')
            ->whereDate('employees.hire_date', '<=', today())
            ->where(function ($query) {
                $query->whereNull('employees.termination_date')
                    ->orWhereDate(
                        'employees.termination_date',
                        '>',
                        today()
                    );
            });
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function activeShifts(): HasMany
    {
        return $this->shifts()
            ->where('is_active', true);
    }

    /*
    |--------------------------------------------------------------------------
    | Approval Relationships
    |--------------------------------------------------------------------------
    */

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

    public function rejectedApprovalRequests(): HasMany
    {
        return $this->approvalRequests()
            ->where('status', 'rejected');
    }

    public function cancelledApprovalRequests(): HasMany
    {
        return $this->approvalRequests()
            ->where('status', 'cancelled');
    }

    /*
    |--------------------------------------------------------------------------
    | Organization Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }


    public function rootDepartments(): HasMany
    {
        return $this->departments()
            ->whereNull('parent_id');
    }
}
