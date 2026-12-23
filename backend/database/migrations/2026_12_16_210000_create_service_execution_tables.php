<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('agricultural_service_execution_links')) {
            Schema::create(
                'agricultural_service_execution_links',
                function (Blueprint $table) {
                    $table->id();
                    $table->ulid('public_id')->unique();

                    $table->foreignId('service_request_id')->unique()
                        ->constrained('agricultural_service_requests', indexName: 'fk_exec_request')
                        ->restrictOnDelete();

                    $table->foreignId('quote_id')->unique()
                        ->constrained('agricultural_service_quotes', indexName: 'fk_exec_quote')
                        ->restrictOnDelete();

                    $table->foreignId('project_id')->unique()
                        ->constrained('agricultural_projects', indexName: 'fk_exec_project')
                        ->restrictOnDelete();

                    $table->foreignId('created_by')
                        ->constrained('users', indexName: 'fk_exec_creator')
                        ->restrictOnDelete();

                    $table->timestamps();
                }
            );
        }

        if (!Schema::hasTable('agricultural_service_execution_reports')) {
            Schema::create(
                'agricultural_service_execution_reports',
                function (Blueprint $table) {
                    $table->id();
                    $table->ulid('public_id')->unique();

                    $table->foreignId('execution_id')
                        ->constrained('agricultural_service_execution_links', indexName: 'fk_exec_report')
                        ->restrictOnDelete();

                    $table->unsignedInteger('version');
                    $table->uuid('request_key');
                    $table->text('summary');
                    $table->string('status', 30)->default('submitted');

                    $table->foreignId('submitted_by')
                        ->constrained('users', indexName: 'fk_exec_report_creator')
                        ->restrictOnDelete();

                    $table->foreignId('decided_by')->nullable()
                        ->constrained('users', indexName: 'fk_exec_report_reviewer')
                        ->restrictOnDelete();

                    $table->text('customer_comment')->nullable();
                    $table->timestamp('decided_at')->nullable();
                    $table->timestamps();

                    $table->unique(
                        ['execution_id', 'version'],
                        'uq_exec_report_version'
                    );

                    $table->unique(
                        ['execution_id', 'request_key'],
                        'uq_exec_report_key'
                    );
                }
            );
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Service execution audit history must not be removed automatically.'
        );
    }
};