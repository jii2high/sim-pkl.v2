<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A student may propose a company that is not in the master data yet. Hubin
 * verifies the proposal and only then creates the Company + CompanyPeriod, so
 * the master data never holds unverified rows (BR-101, BR-102).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_proposals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('status', 20)->default('menunggu');
            $table->string('review_note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('company_period_id')->nullable()->constrained('company_periods')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'academic_year_id', 'status'], 'idx_company_proposals_student_year');
            $table->index('status', 'idx_company_proposals_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_proposals');
    }
};
