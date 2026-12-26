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
        Schema::create('candidate_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline', 150);
            $table->text('bio')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('city', 100)->nullable();
            $table->unsignedTinyInteger('years_experience')->default(0);
            $table->string('resume_path')->nullable();
            $table->boolean('is_searchable')->default(false);
            $table->timestamps();

            $table->index(['is_searchable', 'city', 'years_experience']);
            $table->index(['is_searchable', 'updated_at']);
        });

        Schema::create('candidate_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_profile_id')->constrained()->cascadeOnDelete();
            $table->string('institution', 150);
            $table->string('degree', 150);
            $table->string('field_of_study', 150)->nullable();
            $table->unsignedSmallInteger('start_year');
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_profile_id')->constrained()->cascadeOnDelete();
            $table->string('company_name', 150);
            $table->string('job_title', 150);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // SQLite, used by the quick test run, cannot add a CHECK to an existing table.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE candidate_educations ADD CONSTRAINT candidate_educations_years_check CHECK (end_year IS NULL OR end_year >= start_year)');
            DB::statement('ALTER TABLE candidate_experiences ADD CONSTRAINT candidate_experiences_dates_check CHECK (end_date IS NULL OR end_date >= start_date)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('candidate_experiences');
        Schema::dropIfExists('candidate_educations');
        Schema::dropIfExists('candidate_profiles');
    }
};
