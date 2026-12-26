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
        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('opportunity_skill', function (Blueprint $table) {
            $table->foreignId('opportunity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->restrictOnDelete();
            $table->boolean('is_required')->default(true);

            $table->primary(['opportunity_id', 'skill_id']);
            $table->index(['skill_id', 'opportunity_id']);
        });

        Schema::create('candidate_skill', function (Blueprint $table) {
            $table->foreignId('candidate_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('proficiency');

            $table->primary(['candidate_profile_id', 'skill_id']);
            $table->index(['skill_id', 'proficiency', 'candidate_profile_id']);
        });

        // SQLite, used by the quick test run, cannot add a CHECK to an existing table.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE candidate_skill ADD CONSTRAINT candidate_skill_proficiency_check CHECK (proficiency BETWEEN 1 AND 5)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('candidate_skill');
        Schema::dropIfExists('opportunity_skill');
        Schema::dropIfExists('skills');
    }
};
