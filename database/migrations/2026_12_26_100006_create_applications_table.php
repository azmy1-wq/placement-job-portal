<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('opportunity_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('submitted');
            $table->text('cover_letter')->nullable();
            $table->string('resume_path')->nullable();
            $table->timestamp('applied_at')->useCurrent();
            $table->timestamps();

            $table->unique(['candidate_profile_id', 'opportunity_id'], 'applications_candidate_opportunity_unique');
            $table->index(['opportunity_id', 'status', 'applied_at']);
        });

        // SQLite, used by the quick test run, cannot add a CHECK to an existing table.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE applications ADD CONSTRAINT applications_status_check CHECK (status IN ('submitted', 'under_review', 'shortlisted', 'interview', 'offered', 'hired', 'rejected', 'withdrawn'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
