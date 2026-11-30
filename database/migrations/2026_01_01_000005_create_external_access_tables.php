<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * External portal links and OTP challenges (schema.sql group 08).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_access_links', function (Blueprint $table) {
            $table->id();
            $table->string('purpose', 24);
            $table->foreignId('external_person_id')->constrained('external_people')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('company_period_id')->nullable()->constrained('company_periods')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('major_id')->nullable()->constrained('majors')->restrictOnUpdate()->restrictOnDelete();
            $table->char('token_hash', 64)->unique('uq_external_link_token');
            $table->dateTime('expires_at');
            $table->dateTime('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->string('revoke_reason', 40)->nullable();
            $table->string('active_key', 120)->nullable()->storedAs(
                "CASE WHEN revoked_at IS NOT NULL THEN NULL
                      WHEN purpose = 'industry_assessment' THEN CONCAT(purpose, ':', company_period_id, ':', major_id)
                      ELSE CONCAT(purpose, ':', external_person_id) END"
            );
            $table->foreignId('created_by')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique('active_key', 'uq_external_link_active_target');
            $table->index(['external_person_id', 'expires_at', 'revoked_at'], 'idx_external_links_person_expiry');
            $table->index(['company_period_id', 'major_id', 'purpose'], 'idx_external_links_company_scope');
        });
        DB::statement("ALTER TABLE external_access_links ADD CONSTRAINT chk_external_link_purpose CHECK (purpose IN ('defense', 'report_signing', 'industry_assessment'))");
        DB::statement("ALTER TABLE external_access_links ADD CONSTRAINT chk_external_link_scope CHECK (
            (purpose IN ('defense', 'report_signing') AND company_period_id IS NULL AND major_id IS NULL)
            OR (purpose = 'industry_assessment' AND company_period_id IS NOT NULL AND major_id IS NOT NULL)
        )");

        Schema::create('external_access_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('link_id')->constrained('external_access_links')->restrictOnUpdate()->restrictOnDelete();
            $table->string('code_hash', 255);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('consumed_at')->nullable();
            $table->dateTime('created_at');
            $table->index(['link_id', 'created_at'], 'idx_external_challenges_link');
        });
        DB::statement('ALTER TABLE external_access_challenges ADD CONSTRAINT chk_external_challenge_attempts CHECK (attempts <= 3)');
    }

    public function down(): void
    {
        Schema::dropIfExists('external_access_challenges');
        Schema::dropIfExists('external_access_links');
    }
};
