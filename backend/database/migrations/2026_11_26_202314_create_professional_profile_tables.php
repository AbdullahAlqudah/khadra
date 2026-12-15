<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('specializations', function (Blueprint $table) {
            $table->id();

            $table->string('code', 50)->unique();

            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        Schema::create('professional_qualifications', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('specialization_id')
                ->nullable()
                ->constrained('specializations')
                ->restrictOnDelete();

            $table->foreignId('verification_request_id')
                ->nullable()
                ->constrained(
                    table: 'verification_requests',
                    indexName: 'qualification_verification_fk'
                )
                ->restrictOnDelete();

            $table->foreignId('media_file_id')
                ->nullable()
                ->constrained('media_files')
                ->restrictOnDelete();

            $table->string('qualification_type', 50);

            $table->string('title_ar', 255);
            $table->string('title_en', 255)->nullable();

            $table->string('issuing_institution', 255);

            $table->text('certificate_number')->nullable();

            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();

            $table->string('verification_status', 30)
                ->default('unverified')
                ->index();

            $table->timestamps();
        });

        Schema::create('expert_profiles', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('professional_title_ar', 150)->nullable();
            $table->string('professional_title_en', 150)->nullable();

            $table->text('bio_ar')->nullable();
            $table->text('bio_en')->nullable();

            $table->unsignedSmallInteger('years_of_experience')
                ->default(0);

            $table->boolean('offers_online_consultations')
                ->default(false);

            $table->boolean('offers_field_consultations')
                ->default(false);

            $table->boolean('is_public')->default(false);

            $table->string('verification_status', 30)
                ->default('unverified')
                ->index();

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->timestamps();
        });

        Schema::create('expert_specializations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('expert_profile_id')
                ->constrained('expert_profiles')
                ->cascadeOnDelete();

            $table->foreignId('specialization_id')
                ->constrained('specializations')
                ->restrictOnDelete();

            $table->boolean('is_primary')->default(false);

            $table->timestamps();

            $table->unique(
                ['expert_profile_id', 'specialization_id'],
                'expert_specialization_unique'
            );
        });

        DB::statement("
            ALTER TABLE professional_qualifications
            ADD CONSTRAINT chk_qualification_dates
            CHECK (
                issued_at IS NULL
                OR expires_at IS NULL
                OR expires_at >= issued_at
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('expert_specializations');
        Schema::dropIfExists('expert_profiles');
        Schema::dropIfExists('professional_qualifications');
        Schema::dropIfExists('specializations');
    }
};
