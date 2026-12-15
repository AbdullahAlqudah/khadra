<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_members', function (Blueprint $table) {
            $table->string('membership_role', 30)
                ->default('member')
                ->after('status');

            $table->index(
                ['organization_id', 'membership_role', 'status'],
                'org_members_role_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('organization_members', function (Blueprint $table) {
            $table->dropIndex('org_members_role_status_index');

            $table->dropColumn('membership_role');
        });
    }
};