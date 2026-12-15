<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_security_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('last_used_totp_step')
                ->nullable()
                ->after('two_factor_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('user_security_settings', function (Blueprint $table) {
            $table->dropColumn('last_used_totp_step');
        });
    }
};