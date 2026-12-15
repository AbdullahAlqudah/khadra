<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'corporate_initiatives',
            'corporate_partnerships',
            'sustainability_metrics',
            'sustainability_records',
            'sustainability_targets',
            'content_categories',
            'content_entries',
            'content_faqs',
            'content_announcements',
            'content_campaigns',
        ] as $table) {
            if (Schema::hasTable($table)) {
                throw new RuntimeException("Existing table: {$table}");
            }
        }

        Schema::create('corporate_initiatives', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();
            $table->string('name_ar', 200);
            $table->string('name_en', 200);
            $table->text('description_ar');
            $table->text('description_en');
            $table->string('initiative_type', 40);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamps();
        });

        Schema::create('corporate_partnerships', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('partner_organization_id')
                ->constrained('organizations')->restrictOnDelete();
            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();
            $table->string('title', 200);
            $table->text('scope');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamps();
        });

        Schema::create('sustainability_metrics', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 60)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('unit', 30);
            $table->string('direction', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sustainability_records', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('sustainability_metric_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')
                ->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()
                ->constrained('users')->restrictOnDelete();
            $table->date('recorded_on');
            $table->decimal('value', 18, 3);
            $table->string('source', 255);
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending');
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['organization_id', 'sustainability_metric_id', 'recorded_on'],
                'sustainability_daily_unique'
            );
        });

        Schema::create('sustainability_targets', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('organization_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('sustainability_metric_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();
            $table->decimal('target_value', 18, 3);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 30)->default('active');
            $table->timestamps();
        });

        Schema::create('content_categories', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('slug', 150)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('content_entries', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('content_category_id')->nullable()
                ->constrained()->restrictOnDelete();
            $table->foreignId('created_by')
                ->constrained('users')->restrictOnDelete();
            $table->foreignId('published_by')->nullable()
                ->constrained('users')->restrictOnDelete();
            $table->string('slug', 150)->unique();
            $table->string('content_type', 30);
            $table->string('title_ar', 200);
            $table->string('title_en', 200);
            $table->text('summary_ar')->nullable();
            $table->text('summary_en')->nullable();
            $table->longText('body_ar');
            $table->longText('body_en');
            $table->string('status', 30)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('content_faqs', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('question_ar', 500);
            $table->string('question_en', 500);
            $table->text('answer_ar');
            $table->text('answer_en');
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 30)->default('draft');
            $table->timestamps();
        });

        Schema::create('content_announcements', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('title_ar', 200);
            $table->string('title_en', 200);
            $table->text('body_ar');
            $table->text('body_en');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 30)->default('draft');
            $table->timestamps();
        });

        Schema::create('content_campaigns', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('title_ar', 200);
            $table->string('title_en', 200);
            $table->text('body_ar');
            $table->text('body_en');
            $table->string('campaign_type', 30);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 30)->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'content_campaigns',
            'content_announcements',
            'content_faqs',
            'content_entries',
            'content_categories',
            'sustainability_targets',
            'sustainability_records',
            'sustainability_metrics',
            'corporate_partnerships',
            'corporate_initiatives',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};