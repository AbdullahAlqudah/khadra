<?php

namespace App\Modules\Identity\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'public_id' => $this->public_id,

            'name' => $this->name,

            'email' => $this->email,

            'phone' => $this->phone,

            'email_verified' =>
                $this->email_verified_at !== null,

            'phone_verified' =>
                $this->phone_verified_at !== null,

            'status' => $this->status,

            'roles' => $this->getRoleNames(),

            'last_login_at' => $this->last_login_at,

            'created_at' => $this->created_at,

            'updated_at' => $this->updated_at,
        ];
    }
}