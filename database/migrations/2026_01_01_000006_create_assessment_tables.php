<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Assessment forms, grading schemes, defenses, and final grades
 * (schema.sql groups 09 and 10).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('major_id')->constrained('majors')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->restrictOnUpdate()->restrictOnDelete();
            $table->boolean('is_template')->default(false);
            $table->string('title', 180);
            $table->string('assessor_type', 16);
            $table->boolean('uses_time_allocation')->default(false);
            $table->boolean('has_attendance')->default(false);
            $table->boolean('has_notes')->default(false);
            $table->foreignId('duplicated_from_form_id')->nullable()->constrained('assessment_forms')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('locked_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('template_key', 40)->nullable()->storedAs(
                'CASE WHEN is_template = 1 THEN CONCAT(major_id, \':\', assessor_type) ELSE NULL END'
            );
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique('template_key', 'uq_assessment_form_template');
            $table->index(['major_id', 'academic_year_id', 'assessor_type'], 'idx_assessment_forms_scope');
        });
        DB::statement("ALTER TABLE assessment_forms ADD CONSTRAINT chk_assessment_form_assessor CHECK (assessor_type IN ('industry', 'defense'))");
        DB::statement('ALTER TABLE assessment_forms ADD CONSTRAINT chk_assessment_form_year CHECK (
            (is_template = 1 AND academic_year_id IS NULL)
            OR (is_template = 0 AND academic_year_id IS NOT NULL)
        )');

        Schema::create('assessment_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('assessment_forms')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['id', 'form_id'], 'uq_assessment_section_id_form');
            $table->index(['form_id', 'sort_order'], 'idx_assessment_sections_order');
        });

        Schema::create('assessment_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('form_id');
            $table->unsignedBigInteger('section_id');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('label', 255);
            $table->text('description')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['id', 'form_id'], 'uq_assessment_item_id_form');
            $table->index(['section_id', 'sort_order'], 'idx_assessment_items_order');
            $table->foreign(['section_id', 'form_id'], 'fk_assessment_items_section_form')
                ->references(['id', 'form_id'])->on('assessment_sections')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('grading_schemes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('major_id')->constrained('majors')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnUpdate()->restrictOnDelete();
            $table->string('status', 16)->default('draft');
            $table->decimal('passing_score', 5, 2)->nullable();
            $table->foreignId('duplicated_from_scheme_id')->nullable()->constrained('grading_schemes')->restrictOnUpdate()->restrictOnDelete();
            $table->string('published_scope_key', 100)->nullable()->storedAs(
                "CASE WHEN status = 'published' THEN CONCAT(academic_year_id, ':', major_id) ELSE NULL END"
            );
            $table->dateTime('published_at')->nullable();
            $table->dateTime('locked_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique('published_scope_key', 'uq_grading_scheme_published');
            $table->index(['major_id', 'academic_year_id', 'status'], 'idx_grading_schemes_scope');
        });
        DB::statement("ALTER TABLE grading_schemes ADD CONSTRAINT chk_grading_scheme_status CHECK (status IN ('draft', 'published', 'archived'))");
        DB::statement('ALTER TABLE grading_schemes ADD CONSTRAINT chk_grading_scheme_passing CHECK (passing_score IS NULL OR passing_score BETWEEN 0 AND 100)');

        Schema::create('grading_scheme_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('grading_schemes')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('form_id')->constrained('assessment_forms')->restrictOnUpdate()->restrictOnDelete();
            $table->string('label', 120);
            $table->decimal('weight', 5, 2);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['scheme_id', 'form_id'], 'uq_scheme_component_form');
            $table->index(['scheme_id', 'sort_order'], 'idx_scheme_components_order');
        });
        DB::statement('ALTER TABLE grading_scheme_components ADD CONSTRAINT chk_scheme_component_weight CHECK (weight > 0 AND weight <= 100)');

        Schema::create('defense_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('examiner_external_person_id')->constrained('external_people')->restrictOnUpdate()->restrictOnDelete();
            $table->date('scheduled_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('room', 120);
            $table->string('status', 20)->default('scheduled');
            $table->unsignedTinyInteger('attempt_no')->default(1);
            $table->foreignId('rescheduled_from_id')->nullable()->constrained('defense_schedules')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('scheduled_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedBigInteger('active_application_id')->nullable()->storedAs(
                "CASE WHEN status = 'scheduled' THEN application_id ELSE NULL END"
            );
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique('active_application_id', 'uq_defense_one_active_schedule');
            $table->unique(['application_id', 'attempt_no'], 'uq_defense_attempt');
            $table->unique(['id', 'application_id'], 'uq_defense_schedule_id_application');
            $table->index(['examiner_external_person_id', 'scheduled_date', 'starts_at'], 'idx_defense_examiner_conflict');
            $table->index(['room', 'scheduled_date', 'starts_at'], 'idx_defense_room_conflict');
            $table->index(['scheduled_date', 'status'], 'idx_defense_date_status');
        });
        DB::statement('ALTER TABLE defense_schedules ADD CONSTRAINT chk_defense_schedule_time CHECK (starts_at < ends_at)');
        DB::statement("ALTER TABLE defense_schedules ADD CONSTRAINT chk_defense_schedule_status CHECK (status IN ('scheduled', 'completed', 'absent', 'cancelled'))");

        Schema::create('assessment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('assessment_forms')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('application_id')->constrained('applications')->restrictOnUpdate()->restrictOnDelete();
            $table->string('assessor_type', 16);
            $table->unsignedBigInteger('defense_schedule_id')->nullable();
            $table->foreignId('external_person_id')->constrained('external_people')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('external_access_link_id')->nullable()->constrained('external_access_links')->restrictOnUpdate()->restrictOnDelete();
            $table->decimal('component_score', 7, 4);
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sick_count')->nullable();
            $table->unsignedSmallInteger('permit_count')->nullable();
            $table->unsignedSmallInteger('absent_count')->nullable();
            $table->dateTime('submitted_at');
            $table->dateTime('locked_at')->nullable();
            $table->dateTime('unlocked_at')->nullable();
            $table->foreignId('unlocked_by')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('unlock_reason', 500)->nullable();
            $table->string('unique_scope_key', 60)->storedAs(
                'CONCAT(form_id, \':\', application_id, \':\', COALESCE(defense_schedule_id, 0))'
            );
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique('unique_scope_key', 'uq_assessment_submission_scope');
            $table->unique(['id', 'form_id'], 'uq_assessment_submission_id_form');
            $table->index(['application_id', 'assessor_type'], 'idx_assessment_submissions_application');
            $table->index('external_access_link_id', 'idx_assessment_submissions_link');
            $table->foreign(['defense_schedule_id', 'application_id'], 'fk_assessment_submissions_defense')
                ->references(['id', 'application_id'])->on('defense_schedules')
                ->restrictOnUpdate()->restrictOnDelete();
        });
        DB::statement("ALTER TABLE assessment_submissions ADD CONSTRAINT chk_assessment_submission_type CHECK (assessor_type IN ('industry', 'defense'))");
        DB::statement('ALTER TABLE assessment_submissions ADD CONSTRAINT chk_assessment_submission_score CHECK (component_score BETWEEN 0 AND 100)');
        DB::statement('ALTER TABLE assessment_submissions ADD CONSTRAINT chk_assessment_submission_defense CHECK (
            (assessor_type = \'defense\' AND defense_schedule_id IS NOT NULL)
            OR (assessor_type = \'industry\' AND defense_schedule_id IS NULL)
        )');

        Schema::create('assessment_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('submission_id');
            $table->unsignedBigInteger('form_id');
            $table->unsignedBigInteger('item_id');
            $table->decimal('score', 5, 2);
            $table->decimal('time_allocation', 6, 2)->nullable();
            $table->string('remark', 255)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['submission_id', 'item_id'], 'uq_assessment_score_item');
            $table->foreign(['submission_id', 'form_id'], 'fk_assessment_scores_submission_form')
                ->references(['id', 'form_id'])->on('assessment_submissions')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['item_id', 'form_id'], 'fk_assessment_scores_item_form')
                ->references(['id', 'form_id'])->on('assessment_items')
                ->restrictOnUpdate()->restrictOnDelete();
        });
        DB::statement('ALTER TABLE assessment_scores ADD CONSTRAINT chk_assessment_score_range CHECK (score BETWEEN 0 AND 100)');
        DB::statement('ALTER TABLE assessment_scores ADD CONSTRAINT chk_assessment_score_time CHECK (time_allocation IS NULL OR time_allocation >= 0)');

        Schema::create('final_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('scheme_id')->constrained('grading_schemes')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedSmallInteger('version_no');
            $table->decimal('final_score', 6, 2);
            $table->boolean('is_pass')->nullable();
            $table->json('component_snapshot');
            $table->boolean('is_current')->default(true);
            $table->unsignedBigInteger('current_application_id')->nullable()->storedAs(
                'CASE WHEN is_current = 1 THEN application_id ELSE NULL END'
            );
            $table->foreignId('finalized_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('finalized_at');
            $table->foreignId('released_by')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('released_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['application_id', 'version_no'], 'uq_final_grade_version');
            $table->unique('current_application_id', 'uq_final_grade_current');
            $table->index(['released_at', 'is_current'], 'idx_final_grades_release');
        });
        DB::statement('ALTER TABLE final_grades ADD CONSTRAINT chk_final_grade_score CHECK (final_score BETWEEN 0 AND 100)');
    }

    public function down(): void
    {
        Schema::dropIfExists('final_grades');
        Schema::dropIfExists('assessment_scores');
        Schema::dropIfExists('assessment_submissions');
        Schema::dropIfExists('defense_schedules');
        Schema::dropIfExists('grading_scheme_components');
        Schema::dropIfExists('grading_schemes');
        Schema::dropIfExists('assessment_items');
        Schema::dropIfExists('assessment_sections');
        Schema::dropIfExists('assessment_forms');
    }
};
