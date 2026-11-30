<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Supervision, final reports, and the 5-TTD chain (schema.sql groups 06 and 07).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supervisor_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('teacher_user_id')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ended_at')->nullable();
            $table->string('end_reason', 16)->nullable();
            $table->unsignedBigInteger('active_application_id')->nullable()->storedAs(
                'CASE WHEN ended_at IS NULL THEN application_id ELSE NULL END'
            );
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique('active_application_id', 'uq_supervisor_active_application');
            $table->index(['teacher_user_id', 'ended_at'], 'idx_supervisor_teacher_active');
            $table->index(['application_id', 'starts_at'], 'idx_supervisor_application_history');
        });
        DB::statement("ALTER TABLE supervisor_assignments ADD CONSTRAINT chk_supervisor_end_reason CHECK (end_reason IS NULL OR end_reason IN ('diganti', 'mundur'))");

        Schema::create('guidance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('supervisor_assignment_id')->nullable()->constrained('supervisor_assignments')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('student_file_id')->constrained('files')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('feedback_file_id')->nullable()->constrained('files')->restrictOnUpdate()->restrictOnDelete();
            $table->text('student_note')->nullable();
            $table->foreignId('teacher_user_id')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->text('teacher_feedback')->nullable();
            $table->dateTime('uploaded_at');
            $table->dateTime('replied_at')->nullable();
            $table->dateTime('last_reminded_at')->nullable();
            $table->dateTime('archived_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['application_id', 'uploaded_at'], 'idx_guidance_application_time');
            $table->index(['teacher_user_id', 'replied_at', 'uploaded_at'], 'idx_guidance_waiting_teacher');
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique('uq_reports_application')->constrained('applications')->restrictOnUpdate()->restrictOnDelete();
            $table->string('status', 32)->default('menunggu_bagian_akhir');
            $table->unsignedTinyInteger('current_step')->nullable();
            $table->dateTime('final_part_marked_at')->nullable();
            $table->char('public_token_hash', 64)->nullable()->unique('uq_reports_public_token');
            $table->foreignId('approval_sheet_file_id')->nullable()->constrained('files')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('legit_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['status', 'current_step'], 'idx_reports_status_step');
        });
        DB::statement('ALTER TABLE reports ADD CONSTRAINT chk_reports_current_step CHECK (current_step IS NULL OR current_step BETWEEN 1 AND 5)');

        Schema::create('report_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedSmallInteger('version_no');
            $table->foreignId('file_id')->constrained('files')->restrictOnUpdate()->restrictOnDelete();
            $table->char('sha256', 64);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('uploaded_at');
            $table->dateTime('created_at')->nullable();
            $table->unique(['report_id', 'version_no'], 'uq_report_version');
            $table->unique(['id', 'report_id'], 'uq_report_version_id_report');
            $table->index(['report_id', 'uploaded_at'], 'idx_report_versions_uploaded');
        });

        Schema::create('report_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('step_no');
            $table->string('status', 16)->default('waiting');
            $table->string('method', 16)->nullable();
            $table->unsignedBigInteger('signed_version_id')->nullable();
            $table->foreignId('signer_user_id')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('signer_external_person_id')->nullable()->constrained('external_people')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('signed_at')->nullable();
            $table->text('latest_note')->nullable();
            $table->dateTime('last_reminded_at')->nullable();
            $table->foreignId('same_signer_exception_by')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('same_signer_exception_reason', 500)->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['report_id', 'step_no'], 'uq_report_approval_step');
            $table->index(['step_no', 'status'], 'idx_report_approvals_status');
            $table->index(['signer_external_person_id', 'status'], 'idx_report_approvals_external_signer');
            $table->foreign(['signed_version_id', 'report_id'], 'fk_report_approvals_version_report')
                ->references(['id', 'report_id'])->on('report_versions')
                ->restrictOnUpdate()->restrictOnDelete();
        });
        DB::statement('ALTER TABLE report_approvals ADD CONSTRAINT chk_report_approval_step CHECK (step_no BETWEEN 1 AND 5)');
        DB::statement('ALTER TABLE report_approvals ADD CONSTRAINT chk_report_approval_signer CHECK (signer_user_id IS NULL OR signer_external_person_id IS NULL)');
        DB::statement("ALTER TABLE report_approvals ADD CONSTRAINT chk_report_approval_method CHECK (method IS NULL OR method IN ('digital', 'fallback'))");

        Schema::create('report_approval_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('step_no');
            $table->string('event_type', 16);
            $table->string('method', 16)->default('digital');
            $table->unsignedBigInteger('signed_version_id')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('signer_external_person_id')->nullable()->constrained('external_people')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('proof_file_id')->nullable()->constrained('files')->restrictOnUpdate()->restrictOnDelete();
            $table->text('note')->nullable();
            $table->dateTime('occurred_at');
            $table->index(['report_id', 'step_no', 'occurred_at'], 'idx_report_approval_events_report_step');
            $table->index(['actor_user_id', 'occurred_at'], 'idx_report_approval_events_actor');
            $table->foreign(['signed_version_id', 'report_id'], 'fk_report_approval_events_version_report')
                ->references(['id', 'report_id'])->on('report_versions')
                ->restrictOnUpdate()->restrictOnDelete();
        });
        DB::statement('ALTER TABLE report_approval_events ADD CONSTRAINT chk_report_event_step CHECK (step_no BETWEEN 1 AND 5)');
        DB::statement("ALTER TABLE report_approval_events ADD CONSTRAINT chk_report_event_type CHECK (event_type IN ('approved', 'rejected'))");
        DB::statement("ALTER TABLE report_approval_events ADD CONSTRAINT chk_report_event_method CHECK (method IN ('digital', 'fallback'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('report_approval_events');
        Schema::dropIfExists('report_approvals');
        Schema::dropIfExists('report_versions');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('guidance_entries');
        Schema::dropIfExists('supervisor_assignments');
    }
};
