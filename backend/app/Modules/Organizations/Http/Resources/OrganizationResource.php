<?php

namespace App\Modules\Organizations\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'public_id' => $this->public_id,

            'legal_name' => $this->legal_name,

            'commercial_name' => $this->commercial_name,

            'registration_number' =>
                $this->registration_number,

            'tax_number' => $this->tax_number,

            'legal_structure' => $this->legal_structure,

            'country_id' => $this->country_id,

            'business_email' => $this->business_email,

            'business_phone' => $this->business_phone,

            'organization_kind' => $this->organization_kind,

            'status' => $this->status,

            'verification_status' =>
                $this->verification_status,

            'created_at' => $this->created_at,
        ];
    }
}