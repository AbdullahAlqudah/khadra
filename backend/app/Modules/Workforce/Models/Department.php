<?php

namespace App\Modules\Workforce\Models;

use App\Modules\Organizations\Models\Organization;
use App\Shared\Models\BaseModel;
use App\Shared\Traits\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Department extends BaseModel
{
    use HasPublicId;

    protected $table = 'departments';

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'parent_id'
        );
    }

    public function children(): HasMany
    {
        return $this->hasMany(
            self::class,
            'parent_id'
        );
    }

    public function activeChildren(): HasMany
    {
        return $this->children()
            ->where('is_active', true);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }

    public function activePositions(): HasMany
    {
        return $this->positions()
            ->where('is_active', true);
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function activeTeams(): HasMany
    {
        return $this->teams()
            ->where('status', 'active');
    }

    public function employeeAssignments(): HasManyThrough
    {
        return $this->hasManyThrough(
            EmployeeAssignment::class,
            Position::class,
            'department_id',
            'position_id',
            'id',
            'id'
        );
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function isRootDepartment(): bool
    {
        return $this->parent_id === null;
    }

    public function isSubDepartment(): bool
    {
        return $this->parent_id !== null;
    }

    public function hasValidParent(): bool
    {
        if ($this->isRootDepartment()) {
            return true;
        }

        $parent = $this->parent;

        if (
            $parent === null
            || $this->organization_id === null
        ) {
            return false;
        }

        return (string) $parent->id
                !== (string) $this->id
            && (string) $parent->organization_id
                === (string) $this->organization_id;
    }
}