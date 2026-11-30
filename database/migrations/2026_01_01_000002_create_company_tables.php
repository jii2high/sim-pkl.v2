<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Companies, external people, quotas, and the private file registry
 * (schema.sql groups 02 and 03).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->text('address')->nullable();
            $table->string('email', 254)->nullable();
            $table->string('email_normalized', 254)->nullable()->unique('uq_companies_email_normalized');
            $table->string('website', 255)->nullable();
            $table->string('website_normalized', 255)->nullable()->unique('uq_companies_website_normalized');
            $table->string('phone', 40)->nullable();
            $table->string('phone_normalized', 40)->nullable()->unique('uq_companies_phone_normalized');
            $table->string('contact_name', 150)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('merged_into_company_id')->nullable()->constrained('companies')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('merged_at')->nullable();
            $table->foreignId('merged_by')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index('name', 'idx_companies_name');
            $table->index('is_active', 'idx_companies_active');
        });

        Schema::create('external_people', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 150);
            $table->string('organization', 180)->nullable();
            $table->string('email', 254);
            $table->string('email_normalized', 254)->unique('uq_external_people_email');
            $table->string('phone', 40)->nullable();
            $table->dateTime('email_verified_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index('full_name', 'idx_external_people_name');
            $table->index('is_active', 'idx_external_people_active');
        });

        Schema::create('company_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('external_person_id')->constrained('external_people')->restrictOnUpdate()->restrictOnDelete();
            $table->string('contact_role', 32);
            $table->dateTime('starts_at');
            $table->dateTime('ended_at')->nullable();
            $table->string('current_role_key', 100)->nullable()->storedAs(
                "CASE WHEN ended_at IS NULL THEN CONCAT(company_id, ':', contact_role) ELSE NULL END"
            );
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique('current_role_key', 'uq_company_contacts_current_role');
            $table->unique(['company_id', 'external_person_id', 'contact_role', 'starts_at'], 'uq_company_contacts_person_role');
            $table->index(['external_person_id', 'ended_at'], 'idx_company_contacts_person');
        });

        Schema::create('company_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnUpdate()->restrictOnDelete();
            $table->unsignedSmallInteger('quota_override')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['company_id', 'academic_year_id'], 'uq_company_period');
            $table->unique(['id', 'academic_year_id'], 'uq_company_period_id_year');
            $table->index(['academic_year_id', 'is_active'], 'idx_company_period_year');
        });

        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique('uq_files_uuid');
            $table->string('disk', 40);
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 150);
            $table->string('extension', 20);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64);
            $table->string('category', 40);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['disk', 'path'], 'uq_files_disk_path');
            $table->index(['category', 'created_at'], 'idx_files_category_created');
            $table->index('sha256', 'idx_files_sha256');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('files');
        Schema::dropIfExists('company_periods');
        Schema::dropIfExists('company_contacts');
        Schema::dropIfExists('external_people');
        Schema::dropIfExists('companies');
    }
};
