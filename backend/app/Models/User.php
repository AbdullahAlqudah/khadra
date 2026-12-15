<?php

namespace App\Models;

use App\Shared\Traits\HasUserAudit;
use App\Shared\Traits\HasPublicId;
use App\Shared\Traits\HasMedia;
use App\Shared\Models\Media\MediaFile;
use App\Shared\Models\Verification\VerificationRequest;
use App\Shared\Models\Verification\VerificationReview;
use App\Shared\Models\Professional\ProfessionalQualification;
use App\Shared\Models\Professional\ExpertProfile;
use App\Shared\Models\Settings\SystemSetting;
use App\Shared\Models\Legal\LegalPolicyVersion;
use App\Shared\Models\Legal\UserConsent;
use App\Shared\Models\Approvals\ApprovalWorkflowVersion;
use App\Shared\Models\Approvals\ApprovalRequest;
use App\Shared\Models\Approvals\ApprovalRequestStep;
use App\Shared\Models\Approvals\ApprovalDecision;
use App\Modules\Identity\Models\UserPreference;
use App\Modules\Identity\Models\UserSecuritySetting;
use App\Modules\Identity\Models\UserStatusHistory;
use App\Modules\Identity\Models\AuthorizationScope;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Customers\Models\Customer;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerActivity;
use App\Modules\Partners\Models\PartnerStatusHistory;
use App\Modules\Partners\Models\PartnerActivityStatusHistory;
use App\Modules\Workforce\Models\Employee;
use App\Modules\Workforce\Models\EmployeeCompensation;
use App\Modules\Workforce\Models\EmployeeStatusHistory;
use App\Modules\Workforce\Models\AttendanceRecord;
use App\Modules\Workforce\Models\WorkLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use HasRoles;
    use HasPublicId;
    use HasMedia;
    use SoftDeletes;
    use HasUserAudit;

    protected $guard_name = 'web';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deleted_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Identity Relationships
    |--------------------------------------------------------------------------
    */

    public function preference(): HasOne
    {
        return $this->hasOne(UserPreference::class);
    }

    public function securitySetting(): HasOne
    {
        return $this->hasOne(UserSecuritySetting::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(UserStatusHistory::class);
    }

    public function performedStatusChanges(): HasMany
    {
        return $this->hasMany(
            UserStatusHistory::class,
            'changed_by_user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Organization Relationships
    |--------------------------------------------------------------------------
    */

    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(
            Organization::class,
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

    public function activeOrganizations(): BelongsToMany
    {
        return $this->organizations()
            ->wherePivot('status', 'active')
            ->wherePivotNotNull('joined_at')
            ->wherePivotNull('left_at');
    }

    public function sentOrganizationInvitations(): HasMany
    {
        return $this->hasMany(
            OrganizationInvitation::class,
            'invited_by_user_id'
        );
    }

    public function acceptedOrganizationInvitations(): HasMany
    {
        return $this->hasMany(
            OrganizationInvitation::class,
            'accepted_by_user_id'
        );
    }

    public function invitedOrganizationMembers(): HasMany
    {
        return $this->hasMany(
            OrganizationMember::class,
            'invited_by_user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Customer & Partner Relationships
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

    public function approvedPartnerActivities(): HasMany
    {
        return $this->hasMany(
            PartnerActivity::class,
            'approved_by_user_id'
        );
    }

    public function performedPartnerStatusChanges(): HasMany
    {
        return $this->hasMany(
            PartnerStatusHistory::class,
            'changed_by_user_id'
        );
    }

    public function performedPartnerActivityStatusChanges(): HasMany
    {
        return $this->hasMany(
            PartnerActivityStatusHistory::class,
            'changed_by_user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Authorization Relationships
    |--------------------------------------------------------------------------
    */

    public function authorizationScopes(): HasMany
    {
        return $this->hasMany(AuthorizationScope::class);
    }

    public function effectiveAuthorizationScopes(): HasMany
    {
        return $this->authorizationScopes()
            ->effective();
    }

    public function grantedAuthorizationScopes(): HasMany
    {
        return $this->hasMany(
            AuthorizationScope::class,
            'granted_by_user_id'
        );
    }

    public function revokedAuthorizationScopes(): HasMany
    {
        return $this->hasMany(
            AuthorizationScope::class,
            'revoked_by_user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Media Relationships
    |--------------------------------------------------------------------------
    */

    public function avatar(): BelongsTo
    {
        return $this->belongsTo(
            MediaFile::class,
            'avatar_media_id'
        );
    }

    public function uploadedMediaFiles(): HasMany
    {
        return $this->hasMany(
            MediaFile::class,
            'uploaded_by_user_id'
        );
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

    public function submittedVerificationRequests(): HasMany
    {
        return $this->hasMany(
            VerificationRequest::class,
            'submitted_by_user_id'
        );
    }

    public function assignedVerificationRequests(): HasMany
    {
        return $this->hasMany(
            VerificationRequest::class,
            'assigned_to_user_id'
        );
    }

    public function verificationReviews(): HasMany
    {
        return $this->hasMany(
            VerificationReview::class,
            'reviewer_user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Professional Relationships
    |--------------------------------------------------------------------------
    */

    public function professionalQualifications(): HasMany
    {
        return $this->hasMany(
            ProfessionalQualification::class
        );
    }

    public function verifiedProfessionalQualifications(): HasMany
    {
        return $this->professionalQualifications()
            ->where('verification_status', 'verified');
    }

    public function expertProfile(): HasOne
    {
        return $this->hasOne(ExpertProfile::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Workforce Relationships
    |--------------------------------------------------------------------------
    */

    public function employeeProfiles(): HasManyThrough
    {
        return $this->hasManyThrough(
            Employee::class,
            OrganizationMember::class,
            'user_id',
            'organization_member_id',
            'id',
            'id'
        );
    }

    public function activeEmployeeProfiles(): HasManyThrough
    {
        return $this->employeeProfiles()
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

    public function approvedEmployeeCompensations(): HasMany
    {
        return $this->hasMany(
            EmployeeCompensation::class,
            'approved_by_user_id'
        );
    }

    public function performedEmployeeStatusChanges(): HasMany
    {
        return $this->hasMany(
            EmployeeStatusHistory::class,
            'changed_by_user_id'
        );
    }

    public function approvedAttendanceRecords(): HasMany
    {
        return $this->hasMany(
            AttendanceRecord::class,
            'approved_by_user_id'
        )
            ->where('status', 'approved')
            ->whereNotNull('approved_at');
    }

    public function approvedWorkLogs(): HasMany
    {
        return $this->hasMany(
            WorkLog::class,
            'approved_by_user_id'
        )
            ->where('status', 'approved')
            ->whereNotNull('approved_at');
    }

    /*
    |--------------------------------------------------------------------------
    | System Settings Relationships
    |--------------------------------------------------------------------------
    */

    public function updatedSystemSettings(): HasMany
    {
        return $this->hasMany(
            SystemSetting::class,
            'updated_by_user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Legal Policy Relationships
    |--------------------------------------------------------------------------
    */

    public function publishedLegalPolicyVersions(): HasMany
    {
        return $this->hasMany(
            LegalPolicyVersion::class,
            'published_by_user_id'
        );
    }

    public function userConsents(): HasMany
    {
        return $this->hasMany(UserConsent::class);
    }

    public function acceptedConsents(): HasMany
    {
        return $this->userConsents()
            ->accepted();
    }

    public function declinedConsents(): HasMany
    {
        return $this->userConsents()
            ->declined();
    }

    public function withdrawnConsents(): HasMany
    {
        return $this->userConsents()
            ->withdrawn();
    }

    public function latestConsent(): HasOne
    {
        return $this->hasOne(UserConsent::class)
            ->ofMany([
                'recorded_at' => 'max',
                'id' => 'max',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Approval Workflow Relationships
    |--------------------------------------------------------------------------
    */

    public function publishedApprovalWorkflowVersions(): HasMany
    {
        return $this->hasMany(
            ApprovalWorkflowVersion::class,
            'published_by_user_id'
        );
    }

    public function requestedApprovals(): HasMany
    {
        return $this->hasMany(
            ApprovalRequest::class,
            'requested_by_user_id'
        );
    }

    public function pendingRequestedApprovals(): HasMany
    {
        return $this->requestedApprovals()
            ->where('status', 'pending');
    }

    public function assignedApprovalSteps(): HasMany
    {
        return $this->hasMany(
            ApprovalRequestStep::class,
            'assigned_to_user_id'
        );
    }

    public function pendingAssignedApprovalSteps(): HasMany
    {
        return $this->assignedApprovalSteps()
            ->where('status', 'pending')
            ->whereNull('completed_at')
            ->whereHas('approvalRequest', function ($query) {
                $query->where('status', 'pending')
                    ->whereNull('resolved_at')
                    ->whereNotNull('submitted_at')
                    ->where('submitted_at', '<=', now())
                    ->where(function ($query) {
                        $query->whereNull('expires_at')
                            ->orWhere('expires_at', '>', now());
                    });
            });
    }

    public function approvalDecisions(): HasMany
    {
        return $this->hasMany(
            ApprovalDecision::class,
            'decided_by_user_id'
        );
    }

    public function approvedDecisions(): HasMany
    {
        return $this->approvalDecisions()
            ->where('decision', 'approved');
    }

    public function rejectedDecisions(): HasMany
    {
        return $this->approvalDecisions()
            ->where('decision', 'rejected');
    }

    public function requestedApprovalChanges(): HasMany
    {
        return $this->approvalDecisions()
            ->where('decision', 'changes_requested');
    }

    /*
    |--------------------------------------------------------------------------
    | Account Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isCustomerAccount(): bool
    {
        return $this->hasRole('customer')
            || $this->customer()->exists();
    }

    public function isBusinessAccount(): bool
    {
        return !$this->isCustomerAccount()
            && !$this->hasAnyRole(['admin', 'super_admin'])
            && $this->hasAnyRole([
                'partner',
                'agricultural_expert',
            ]);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isPhoneVerified(): bool
    {
        return $this->phone_verified_at !== null;
    }
}