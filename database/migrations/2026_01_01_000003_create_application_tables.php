<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Applications, histories, letters, and introduction groups (schema.sql
 * groups 04 and 05). Implements the three documented deviations: one letter
 * counter per academic year, letters.sequence_suffix, and a per-year unique
 * letter number (TRD §6.4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedBigInteger('student_enrollment_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->unsignedBigInteger('major_id');
            $table->unsignedBigInteger('classroom_id');
            $table->unsignedBigInteger('company_period_id');
            $table->string('status', 40)->default('draft');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->dateTime('letter_delivered_at')->nullable();
            $table->foreignId('company_reply_file_id')->nullable()->constrained('files')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('company_reply_uploaded_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('accepted_at')->nullable();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('accept_override_reason', 500)->nullable();
            $table->dateTime('withdrawn_at')->nullable();
            $table->foreignId('withdrawn_by')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('withdrawn_reason', 500)->nullable();
            $table->unsignedBigInteger('active_academic_year_id')->nullable()->storedAs(
                "CASE WHEN status NOT IN ('rejected', 'withdrawn', 'dibatalkan', 'tidak_ada_balasan') THEN academic_year_id ELSE NULL END"
            );
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['student_id', 'active_academic_year_id'], 'uq_application_one_active_per_student_year');
            $table->unique(['id', 'academic_year_id'], 'uq_application_id_year');
            $table->index(['academic_year_id', 'status'], 'idx_applications_year_status');
            $table->index(['major_id', 'status'], 'idx_applications_major_status');
            $table->index(['classroom_id', 'status'], 'idx_applications_class_status');
            $table->index(['company_period_id', 'status'], 'idx_applications_company_status');
            $table->index(['student_enrollment_id', 'status'], 'idx_applications_enrollment_status');
            $table->index(['student_id', 'status'], 'idx_applications_student_status');
            $table->foreign(['student_enrollment_id', 'student_id', 'academic_year_id'], 'fk_applications_enrollment_student_year')
                ->references(['id', 'student_id', 'academic_year_id'])->on('student_enrollments')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['classroom_id', 'academic_year_id'], 'fk_applications_class_year')
                ->references(['id', 'academic_year_id'])->on('classrooms')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['classroom_id', 'major_id'], 'fk_applications_class_major')
                ->references(['id', 'major_id'])->on('classrooms')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['company_period_id', 'academic_year_id'], 'fk_applications_company_period_year')
                ->references(['id', 'academic_year_id'])->on('company_periods')
                ->restrictOnUpdate()->restrictOnDelete();
        });
        DB::statement('ALTER TABLE applications ADD CONSTRAINT chk_application_dates CHECK (start_date IS NULL OR end_date IS NULL OR start_date <= end_date)');

        Schema::create('application_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('actor_role', 40)->nullable();
            $table->string('action', 60);
            $table->string('status_from', 40)->nullable();
            $table->string('status_to', 40)->nullable();
            $table->text('note')->nullable();
            $table->json('metadata')->nullable();
            $table->dateTime('created_at');
            $table->index(['application_id', 'created_at'], 'idx_app_histories_application_time');
            $table->index(['actor_user_id', 'created_at'], 'idx_app_histories_actor_time');
        });

        Schema::create('letter_number_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->unique('uq_letter_sequence_year')->constrained('academic_years')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedBigInteger('last_number')->default(0);
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_type', 24);
            $table->string('number_kind', 20);
            $table->unsignedBigInteger('academic_year_id');
            $table->unsignedBigInteger('company_period_id')->nullable();
            $table->foreignId('supervisor_user_id')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedBigInteger('sequence_no');
            $table->string('sequence_suffix', 3)->default('');
            $table->string('letter_number', 100);
            $table->char('verification_token_hash', 64)->unique('uq_letters_verification_token');
            $table->string('status', 16)->default('berlaku');
            $table->string('status_reason', 500)->nullable();
            $table->foreignId('replaced_by_letter_id')->nullable()->constrained('letters')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('valid_from')->nullable();
            $table->dateTime('valid_until')->nullable();
            $table->foreignId('pdf_file_id')->constrained('files')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('principal_signature_file_id')->constrained('files')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('issued_at');
            $table->foreignId('issued_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('active_supervision_key', 60)->nullable()->storedAs(
                "CASE WHEN status = 'berlaku' AND letter_type = 'tugas_pembimbing' THEN CONCAT(company_period_id, ':', supervisor_user_id) ELSE NULL END"
            );
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['academic_year_id', 'letter_number'], 'uq_letters_year_number');
            $table->unique('active_supervision_key', 'uq_letters_active_supervision');
            $table->unique(['id', 'academic_year_id'], 'uq_letters_id_year');
            $table->index(['company_period_id', 'letter_type', 'status'], 'idx_letters_company_period');
            $table->index(['supervisor_user_id', 'academic_year_id', 'letter_type'], 'idx_letters_supervisor');
            $table->foreign('academic_year_id', 'fk_letters_year')
                ->references('id')->on('academic_years')->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['company_period_id', 'academic_year_id'], 'fk_letters_company_period_year')
                ->references(['id', 'academic_year_id'])->on('company_periods')
                ->restrictOnUpdate()->restrictOnDelete();
        });
        DB::statement("ALTER TABLE letters ADD CONSTRAINT chk_letters_type CHECK (letter_type IN ('pengantar', 'tugas_pembimbing', 'tugas_visitasi', 'keterangan'))");
        DB::statement("ALTER TABLE letters ADD CONSTRAINT chk_letters_status CHECK (status IN ('berlaku', 'digantikan', 'dicabut'))");
        DB::statement("ALTER TABLE letters ADD CONSTRAINT chk_letters_number_kind CHECK (
            (letter_type = 'pengantar' AND number_kind = 'pengantar')
            OR (letter_type IN ('tugas_pembimbing', 'tugas_visitasi') AND number_kind = 'tugas')
            OR (letter_type = 'keterangan' AND number_kind = 'keterangan')
        )");
        DB::statement("ALTER TABLE letters ADD CONSTRAINT chk_letters_shape CHECK (
            (letter_type = 'pengantar' AND company_period_id IS NOT NULL AND supervisor_user_id IS NULL)
            OR (letter_type = 'tugas_pembimbing' AND company_period_id IS NOT NULL AND supervisor_user_id IS NOT NULL)
            OR (letter_type = 'tugas_visitasi' AND company_period_id IS NOT NULL AND supervisor_user_id IS NOT NULL AND valid_from IS NOT NULL AND valid_until IS NOT NULL)
            OR (letter_type = 'keterangan')
        )");

        Schema::create('letter_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_id')->constrained('letters')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('application_id')->constrained('applications')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->unique(['letter_id', 'application_id'], 'uq_letter_item_application');
            $table->index(['application_id', 'letter_id'], 'idx_letter_items_application');
        });

        Schema::create('letter_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_id')->constrained('letters')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('file_id')->unique('uq_letter_documents_file')->constrained('files')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->index('letter_id', 'idx_letter_documents_letter');
        });

        Schema::create('introduction_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_period_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->foreignId('letter_id')->nullable()->unique('uq_intro_group_letter')->constrained('letters')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('closed_at')->nullable();
            $table->unsignedBigInteger('open_company_period_id')->nullable()->storedAs(
                'CASE WHEN letter_id IS NULL AND closed_at IS NULL THEN company_period_id ELSE NULL END'
            );
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique('open_company_period_id', 'uq_intro_group_open');
            $table->index(['company_period_id', 'letter_id'], 'idx_intro_group_company');
            $table->foreign(['company_period_id', 'academic_year_id'], 'fk_intro_group_company_period_year')
                ->references(['id', 'academic_year_id'])->on('company_periods')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('introduction_group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('introduction_groups')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('application_id')->unique('uq_intro_member_application')->constrained('applications')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('joined_at');
            $table->index(['group_id', 'joined_at'], 'idx_intro_member_group');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('introduction_group_members');
        Schema::dropIfExists('introduction_groups');
        Schema::dropIfExists('letter_documents');
        Schema::dropIfExists('letter_items');
        Schema::dropIfExists('letters');
        Schema::dropIfExists('letter_number_sequences');
        Schema::dropIfExists('application_histories');
        Schema::dropIfExists('applications');
    }
};
