<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VerificationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [

            [
                'identity',
                'التحقق من الهوية',
                'Identity Verification',
                'user',
                false,
            ],

            [
                'organization_registration',
                'التحقق من تسجيل المؤسسة',
                'Organization Registration',
                'organization',
                false,
            ],

            [
                'partner_verification',
                'التحقق من الشريك',
                'Partner Verification',
                'partner',
                false,
            ],

            [
                'supplier_license',
                'ترخيص المورد',
                'Supplier License',
                'partner_activity',
                true,
            ],

            [
                'nursery_license',
                'ترخيص المشتل',
                'Nursery License',
                'partner_activity',
                true,
            ],

            [
                'service_provider_license',
                'ترخيص مقدم الخدمات',
                'Service Provider License',
                'partner_activity',
                true,
            ],

            [
                'marketplace_seller_verification',
                'التحقق من البائع',
                'Marketplace Seller Verification',
                'partner_activity',
                false,
            ],

            [
                'agricultural_expert_verification',
                'التحقق من الخبير الزراعي',
                'Agricultural Expert Verification',
                'partner_activity',
                false,
            ],

            [
                'professional_qualification',
                'التحقق من المؤهلات المهنية',
                'Professional Qualification',
                'user',
                false,
            ],
        ];

        foreach ($types as [
            $code,
            $ar,
            $en,
            $target,
            $expiry
        ]) {
            if (DB::table('verification_types')
                ->where('code', $code)
                ->exists()) {
                continue;
            }

            DB::table('verification_types')->insert([
                'code' => $code,
                'name_ar' => $ar,
                'name_en' => $en,
                'target_type' => $target,
                'requires_expiry_date' => $expiry,
                'requires_manual_review' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}