<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(
            'user_security_settings',
            function (Blueprint $table) {

                $table->dateTime(
                    'two_factor_setup_expires_at'
                )
                    ->nullable()
                    ->after('two_factor_confirmed_at');

                $table->unsignedBigInteger(
                    'security_version'
                )
                    ->default(1)
                    ->after('password_changed_at');
            }
        );
    }

    public function down(): void
    {
        Schema::table(
            'user_security_settings',
            function (Blueprint $table) {

                $table->dropColumn([
                    'two_factor_setup_expires_at',
                    'security_version',
                ]);
            }
        );
    }
};