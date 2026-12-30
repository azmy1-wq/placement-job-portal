<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SQLite, used by the quick test run, has no full-text index. CandidateSearch uses LIKE there.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('candidate_profiles', fn (Blueprint $table) => $table->fullText(['headline', 'bio']));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('candidate_profiles', fn (Blueprint $table) => $table->dropFullText(['headline', 'bio']));
        }
    }
};
