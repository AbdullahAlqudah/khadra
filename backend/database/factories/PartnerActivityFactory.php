<?php

namespace Database\Factories;

use App\Modules\Partners\Models\PartnerActivity;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PartnerActivityFactory extends Factory
{
    protected $model = PartnerActivity::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'partner_id' => PartnerFactory::new(),
            'activity_id' => fn () => DB::table('activities')
                ->where('code', 'marketplace_seller')
                ->firstOrFail()->id,
            'status' => 'inactive',
            'verification_status' => 'unverified',
            'approval_status' => 'pending',
            'approved_by_user_id' => null,
            'approved_at' => null,
        ];
    }

    public function forActivity(string $code): static
    {
        return $this->state(fn () => [
            'activity_id' => fn () => DB::table('activities')
                ->where('code', $code)
                ->firstOrFail()->id,
        ]);
    }
}