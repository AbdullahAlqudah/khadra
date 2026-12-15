<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_policies', function (Blueprint $table) {
            $table->id();

            $table->string('code', 100)->unique();

            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->string('policy_type', 50)->index();

            $table->boolean('requires_acceptance')->default(false);

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        Schema::create('legal_policy_versions', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('legal_policy_id')
                ->constrained('legal_policies')
                ->restrictOnDelete();

            $table->string('version', 30);

            $table->string('status', 30)
                ->default('draft')
                ->index();

            $table->boolean('requires_reacceptance')
                ->default(false);

            $table->foreignId('published_by_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('published_at')->nullable();

            $table->dateTime('effective_from')->nullable();

            $table->dateTime('effective_until')->nullable();

            $table->timestamps();

            $table->unique(['legal_policy_id', 'version']);
        });

        Schema::create('legal_policy_version_translations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('legal_policy_version_id')
                ->constrained(
                    table: 'legal_policy_versions',
                    indexName: 'lpvt_version_fk'
                )
                ->restrictOnDelete();

            $table->foreignId('language_id')
                ->constrained('languages')
                ->restrictOnDelete();

            $table->string('title', 255);

            $table->longText('content');

            $table->char('content_checksum', 64)->nullable();

            $table->timestamps();

            $table->unique(
                ['legal_policy_version_id', 'language_id'],
                'legal_policy_translation_unique'
            );
        });

        Schema::create('user_consents', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('legal_policy_version_id')
                ->constrained('legal_policy_versions')
                ->restrictOnDelete();

            $table->foreignId('language_id')
                ->nullable()
                ->constrained('languages')
                ->restrictOnDelete();

            $table->string('purpose', 100)->index();

            $table->string('decision', 30);

            $table->string('source', 50)->default('web');

            $table->string('ip_address', 45)->nullable();

            $table->text('user_agent')->nullable();

            $table->dateTime('recorded_at')->useCurrent();

            $table->index(
                ['user_id', 'purpose', 'recorded_at'],
                'user_consent_history_lookup'
            );
        });

        DB::statement("
            ALTER TABLE legal_policy_versions
            ADD CONSTRAINT chk_legal_policy_effective_dates
            CHECK (
                effective_from IS NULL
                OR effective_until IS NULL
                OR effective_until > effective_from
            )
        ");

        DB::statement("
            ALTER TABLE user_consents
            ADD CONSTRAINT chk_user_consent_decision
            CHECK (
                decision IN ('accepted', 'declined', 'withdrawn')
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('user_consents');
        Schema::dropIfExists('legal_policy_version_translations');
        Schema::dropIfExists('legal_policy_versions');
        Schema::dropIfExists('legal_policies');
    }
};
