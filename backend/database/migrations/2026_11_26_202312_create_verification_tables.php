<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_types', function (Blueprint $table) {
            $table->id();

            $table->string('code', 50)->unique();

            $table->string('name_ar', 150);
            $table->string('name_en', 150);

            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();

            $table->string('target_type', 30)->index();

            $table->boolean('requires_expiry_date')->default(false);
            $table->boolean('requires_manual_review')->default(true);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        Schema::create('verification_requests', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->string('request_number', 50)->unique();

            $table->foreignId('verification_type_id')
                ->constrained('verification_types')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('organization_id')
                ->nullable()
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('partner_id')
                ->nullable()
                ->constrained('partners')
                ->restrictOnDelete();

            $table->foreignId('partner_activity_id')
                ->nullable()
                ->constrained('partner_activities')
                ->restrictOnDelete();

            $table->foreignId('submitted_by_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('assigned_to_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status', 30)
                ->default('draft')
                ->index();

            $table->text('applicant_notes')->nullable();

            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('expires_at')->nullable()->index();

            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE verification_requests
            ADD CONSTRAINT chk_verification_target
            CHECK (
                (user_id IS NOT NULL)
                + (organization_id IS NOT NULL)
                + (partner_id IS NOT NULL)
                + (partner_activity_id IS NOT NULL)
                = 1
            )
        ");

        Schema::create('verification_documents', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('verification_request_id')
                ->constrained('verification_requests')
                ->restrictOnDelete();

            $table->foreignId('media_file_id')
                ->constrained('media_files')
                ->restrictOnDelete();

            $table->string('document_type', 50)->index();

            $table->text('document_number')->nullable();

            $table->string('issuing_authority', 255)->nullable();

            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable()->index();

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->text('review_notes')->nullable();

            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE verification_documents
            ADD CONSTRAINT chk_verification_document_dates
            CHECK (
                issued_at IS NULL
                OR expires_at IS NULL
                OR expires_at >= issued_at
            )
        ");

        Schema::create('verification_reviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('verification_request_id')
                ->constrained('verification_requests')
                ->restrictOnDelete();

            $table->foreignId('reviewer_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('decision', 30)->index();

            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);

            $table->text('notes')->nullable();

            $table->dateTime('reviewed_at')->useCurrent();

            $table->timestamps();

            $table->index(
                ['verification_request_id', 'reviewed_at'],
                'verification_review_lookup_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_reviews');
        Schema::dropIfExists('verification_documents');
        Schema::dropIfExists('verification_requests');
        Schema::dropIfExists('verification_types');
    }
};