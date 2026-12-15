<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class KhadraOrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $countryId = DB::table('countries')
            ->where('iso2', 'JO')
            ->value('id');

        if (!$countryId) {
            throw new RuntimeException('Jordan must be seeded first.');
        }

        $publicId = '01KHADRA000000000000000001';

        DB::table('organizations')->insertOrIgnore([
            'public_id' => $publicId,
            'legal_name' => 'KHADRA',
            'commercial_name' => 'خضراء',
            'country_id' => $countryId,
            'organization_kind' => 'company',
            'status' => 'active',
            'verification_status' => 'unverified',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}