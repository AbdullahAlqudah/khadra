<?php

namespace App\Modules\Identity\Verification\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Resources\Json\JsonResource;

class VerificationRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $targets = [
            'user' => ['users', 'user_id'],
            'organization' => ['organizations', 'organization_id'],
            'partner' => ['partners', 'partner_id'],
            'partner_activity' => ['partner_activities', 'partner_activity_id'],
        ];

        $target = $targets[$this->target_type] ?? null;

        $targetPublicId = null;

        if ($target !== null) {
            [$table, $foreignKey] = $target;

            $targetId = $this->resource->{$foreignKey} ?? null;

            if ($targetId !== null) {
                $targetPublicId = DB::table($table)
                    ->where('id', $targetId)
                    ->value('public_id');
            }
        }

        return [
            'target_public_id' => $targetPublicId,
            'public_id' => $this->public_id,

            'request_number' => $this->request_number,

            'verification_type' =>
                $this->verification_type,

            'target_type' => $this->target_type,

            'status' => $this->status,

            'applicant_notes' => $this->applicant_notes,

            'requires_expiry_date' =>
                (bool) $this->requires_expiry_date,

            'submitted_at' => $this->submitted_at,

            'resolved_at' => $this->resolved_at,

            'expires_at' => $this->expires_at,

            'created_at' => $this->created_at,

            'updated_at' => $this->updated_at,
        ];
    }
}