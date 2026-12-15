<?php

namespace App\Modules\Partners\Models;

use App\Models\User;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerActivityStatusHistory extends BaseModel
{
    protected $table = 'partner_activity_status_history';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function partnerActivity(): BelongsTo
    {
        return $this->belongsTo(
            PartnerActivity::class
        );
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'changed_by_user_id'
        );
    }
}