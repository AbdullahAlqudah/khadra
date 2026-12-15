<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table) {
            $table->id();

            $table->ulid('public_id')->unique();

            $table->foreignId('uploaded_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('disk', 50)->default('local');

            $table->string('path', 500);

            $table->string('original_name', 255);
            $table->string('stored_name', 255);

            $table->string('mime_type', 150);
            $table->string('extension', 20)->nullable();

            $table->unsignedBigInteger('size_bytes');

            $table->char('checksum', 64)
                ->nullable()
                ->index();

            $table->string('visibility', 20)
                ->default('private')
                ->index();

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->string('scan_status', 30)
                ->default('pending')
                ->index();

            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();

            $table->json('metadata')->nullable();

            $table->dateTime('scanned_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['disk', 'path']);
        });

        Schema::create('media_attachments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('media_file_id')
                ->constrained('media_files')
                ->restrictOnDelete();

            $table->string('attachable_type', 100);
            $table->unsignedBigInteger('attachable_id');

            $table->string('collection', 50)
                ->default('default');

            $table->string('title_ar', 255)->nullable();
            $table->string('title_en', 255)->nullable();

            $table->string('alt_text_ar', 255)->nullable();
            $table->string('alt_text_en', 255)->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->boolean('is_primary')->default(false);

            $table->timestamps();

            $table->index(
                ['attachable_type', 'attachable_id'],
                'media_attachable_lookup_index'
            );

            $table->unique(
                [
                    'media_file_id',
                    'attachable_type',
                    'attachable_id',
                    'collection'
                ],
                'media_attachment_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_attachments');
        Schema::dropIfExists('media_files');
    }
};