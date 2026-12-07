<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Kaprog can reorder the students inside one defense session. The order is
 * presentation only; the session keeps one date/time/room/examiner block.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('defense_schedules', function (Blueprint $table): void {
            $table->unsignedSmallInteger('session_order')
                ->default(0)
                ->after('attempt_no');
        });
    }

    public function down(): void
    {
        Schema::table('defense_schedules', function (Blueprint $table): void {
            $table->dropColumn('session_order');
        });
    }
};
