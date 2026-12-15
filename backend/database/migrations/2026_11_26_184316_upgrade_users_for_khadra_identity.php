<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->ulid('public_id')
                ->nullable()
                ->unique()
                ->after('id');

            $table->string('phone', 30)
                ->nullable()
                ->unique()
                ->after('email');

            $table->string('status', 30)
                ->default('pending')
                ->index()
                ->after('password');

            $table->unsignedBigInteger('avatar_media_id')
                ->nullable()
                ->index()
                ->after('status');

            $table->dateTime('phone_verified_at')
                ->nullable()
                ->after('email_verified_at');

            $table->dateTime('last_login_at')
                ->nullable()
                ->after('phone_verified_at');

            $table->softDeletes();
        });

        DB::table('users')
            ->whereNull('public_id')
            ->chunkById(500, function ($users) {

                foreach ($users as $user) {
                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'public_id' => (string) Str::ulid(),
                        ]);
                }
            });

        Schema::table('users', function (Blueprint $table) {
            $table->ulid('public_id')
                ->nullable(false)
                ->change();
        });

        DB::table('sessions')
            ->whereNotNull('user_id')
            ->whereNotIn(
                'user_id',
                DB::table('users')->select('id')
            )
            ->update([
                'user_id' => null,
            ]);

        Schema::table('sessions', function (Blueprint $table) {

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sessions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('users', function (Blueprint $table) {

            $table->dropUnique(['public_id']);
            $table->dropUnique(['phone']);

            $table->dropIndex(['status']);
            $table->dropIndex(['avatar_media_id']);

            $table->dropColumn([
                'public_id',
                'phone',
                'status',
                'avatar_media_id',
                'phone_verified_at',
                'last_login_at',
            ]);

            $table->dropSoftDeletes();
        });
    }
};
