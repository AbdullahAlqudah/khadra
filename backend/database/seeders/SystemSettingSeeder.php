<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['general', 'general.platform_name', 'KHADRA', 'string', true, false],
            ['general', 'general.default_locale', 'ar', 'string', true, true],
            ['general', 'general.fallback_locale', 'en', 'string', true, true],
            ['general', 'general.default_currency', 'JOD', 'string', true, true],
            ['general', 'general.default_country', 'JO', 'string', true, true],
            ['general', 'general.timezone', 'Asia/Amman', 'string', true, true],

            ['registration', 'registration.customer_enabled', true, 'boolean', true, true],
            ['registration', 'registration.partner_enabled', true, 'boolean', true, true],

            ['marketplace', 'marketplace.enabled', false, 'boolean', true, true],
            ['services', 'services.enabled', false, 'boolean', true, true],
            ['ai', 'ai.enabled', false, 'boolean', true, true],
            ['payments', 'payments.enabled', false, 'boolean', false, true],
            ['subscriptions', 'subscriptions.enabled', false, 'boolean', true, true],

            ['security', 'security.require_partner_verification', true, 'boolean', false, false],
        ];

        foreach ($settings as [$group, $key, $value, $type, $public, $editable]) {
            DB::table('system_settings')->insertOrIgnore([
                'group' => $group,
                'key' => $key,
                'value' => json_encode(
                    $value,
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                ),
                'value_type' => $type,
                'is_public' => $public,
                'is_editable' => $editable,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}