<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Content, settings, imports, and the append-only audit log (schema.sql group 11).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 500);
            $table->mediumText('answer');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->dateTime('published_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['is_published', 'sort_order'], 'idx_faqs_public_order');
        });
        DB::statement('CREATE INDEX idx_faqs_question ON faqs (question(100))');

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 120)->unique('uq_settings_key');
            $table->json('value_json');
            $table->string('description', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('imports', function (Blueprint $table) {
            $table->id();
            $table->string('import_type', 40);
            $table->foreignId('source_file_id')->constrained('files')->restrictOnUpdate()->restrictOnDelete();
            $table->string('status', 20)->default('queued');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->json('errors_json')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['status', 'created_at'], 'idx_imports_status_created');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('active_role', 40)->nullable();
            $table->string('action', 100);
            $table->string('subject_type', 120);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->dateTime('created_at');
            $table->index(['subject_type', 'subject_id', 'created_at'], 'idx_audit_subject');
            $table->index(['actor_user_id', 'created_at'], 'idx_audit_actor_time');
            $table->index(['action', 'created_at'], 'idx_audit_action_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('imports');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('faqs');
    }
};
