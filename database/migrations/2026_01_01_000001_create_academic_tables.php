<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Accounts and academic master data (schema.sql group 01).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('nip', 30)->nullable()->unique('uq_staff_profiles_nip');
            $table->string('rank_title', 80)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique('uq_academic_years_code');
            $table->string('name', 50);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_locked')->default(false);
            $table->boolean('is_current')->default(false);
            $table->unsignedTinyInteger('current_slot')->nullable()
                ->storedAs('CASE WHEN is_current = 1 THEN 1 ELSE NULL END');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique('current_slot', 'uq_academic_years_current');
        });
        DB::statement('ALTER TABLE academic_years ADD CONSTRAINT chk_academic_year_dates CHECK (starts_on < ends_on)');

        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique('uq_majors_code');
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['is_active', 'name'], 'idx_majors_active_name');
        });

        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('major_id')->constrained('majors')->restrictOnUpdate()->restrictOnDelete();
            $table->string('name', 80);
            $table->unsignedTinyInteger('grade_level')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['academic_year_id', 'major_id', 'name'], 'uq_classrooms_year_major_name');
            $table->unique(['id', 'academic_year_id'], 'uq_classrooms_id_year');
            $table->unique(['id', 'major_id'], 'uq_classrooms_id_major');
            $table->index(['major_id', 'academic_year_id'], 'idx_classrooms_major');
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique('uq_students_user')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('nis', 30)->unique('uq_students_nis');
            $table->string('nisn', 20)->nullable()->unique('uq_students_nisn');
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedBigInteger('classroom_id');
            $table->unsignedSmallInteger('attendance_no')->nullable();
            $table->string('status', 24)->default('active');
            $table->dateTime('enrolled_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['student_id', 'academic_year_id'], 'uq_enrollment_student_year');
            $table->unique(['id', 'student_id', 'academic_year_id'], 'uq_enrollment_id_student_year');
            $table->index(['classroom_id', 'status'], 'idx_enrollments_class_status');
            $table->foreign(['classroom_id', 'academic_year_id'], 'fk_enrollments_class_year')
                ->references(['id', 'academic_year_id'])->on('classrooms')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create('academic_staff_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('assignment_role', 20);
            $table->foreignId('major_id')->nullable()->constrained('majors')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedBigInteger('classroom_id')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->string('scope_key', 40)->nullable()->storedAs(
                "CASE WHEN classroom_id IS NOT NULL THEN CONCAT('C:', classroom_id) ELSE CONCAT('M:', major_id) END"
            );
            $table->string('active_assignment_key', 160)->nullable()->storedAs(
                "CASE WHEN ended_at IS NULL THEN CONCAT(academic_year_id, ':', assignment_role, ':', scope_key, ':', user_id) ELSE NULL END"
            );
            $table->string('exclusive_scope_key', 100)->nullable()->storedAs(
                "CASE WHEN ended_at IS NULL AND assignment_role IN ('kaprog', 'walas') THEN CONCAT(assignment_role, ':', scope_key) ELSE NULL END"
            );
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique('active_assignment_key', 'uq_staff_active_assignment');
            $table->unique(['academic_year_id', 'exclusive_scope_key'], 'uq_staff_exclusive_scope');
            $table->index(['user_id', 'academic_year_id', 'assignment_role'], 'idx_staff_user_year_role');
            $table->index(['major_id', 'academic_year_id', 'assignment_role'], 'idx_staff_major_role');
            $table->index(['classroom_id', 'academic_year_id', 'assignment_role'], 'idx_staff_class_role');
            $table->foreign(['classroom_id', 'academic_year_id'], 'fk_staff_class_year')
                ->references(['id', 'academic_year_id'])->on('classrooms')
                ->restrictOnUpdate()->restrictOnDelete();
        });
        DB::statement("ALTER TABLE academic_staff_assignments ADD CONSTRAINT chk_staff_assignment_scope CHECK (
            (assignment_role = 'walas' AND classroom_id IS NOT NULL AND major_id IS NULL)
            OR (assignment_role IN ('kaprog', 'guru') AND major_id IS NOT NULL AND classroom_id IS NULL)
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_staff_assignments');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('students');
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('staff_profiles');
    }
};
