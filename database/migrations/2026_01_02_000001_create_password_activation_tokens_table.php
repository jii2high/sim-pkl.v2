<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Activation tokens for the second password broker (`activation`), used by
     * the set-password link of accounts created or imported without a password
     * (BR-52). Kept apart from `password_reset_tokens` so the 24-hour
     * activation lifetime cannot weaken the 30-minute reset lifetime.
     */
    public function up(): void
    {
        Schema::create('password_activation_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_activation_tokens');
    }
};
