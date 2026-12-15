<?php

namespace App\Modules\Identity\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthenticatedUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,

            'name' => $this->name,

            'email' => $this->email,

            'status' => $this->status,

            'email_verified' =>
                $this->email_verified_at !== null,

            'roles' => $this->getRoleNames()
                ->values()
                ->all(),

            'permissions' => $this->getAllPermissions()
                ->pluck('name')
                ->values()
                ->all(),
        ];
    }
}