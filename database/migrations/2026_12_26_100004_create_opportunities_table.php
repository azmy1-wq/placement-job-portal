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
        Schema::create('opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 150);
            $table->string('slug', 180)->unique();
            $table->text('description');
            $table->string('type', 20);
            $table->string('work_mode', 20);
            $table->string('city', 100)->nullable();
            $table->unsignedTinyInteger('min_years_experience')->default(0);
            $table->unsignedInteger('salary_min')->nullable();
            $table->unsignedInteger('salary_max')->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('deadline_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index(['status', 'type', 'published_at']);
            $table->index(['status', 'city', 'published_at']);
            $table->index(['status', 'deadline_at']);
            $table->index(['company_id', 'status', 'created_at']);
        });

        // SQLite, used by the quick test run, cannot add a CHECK to an existing table.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE opportunities ADD CONSTRAINT opportunities_type_check CHECK (type IN ('internship', 'full_time', 'part_time', 'contract'))");
            DB::statement("ALTER TABLE opportunities ADD CONSTRAINT opportunities_work_mode_check CHECK (work_mode IN ('on_site', 'hybrid', 'remote'))");
            DB::statement("ALTER TABLE opportunities ADD CONSTRAINT opportunities_status_check CHECK (status IN ('draft', 'published', 'closed', 'removed'))");
            DB::statement('ALTER TABLE opportunities ADD CONSTRAINT opportunities_salary_check CHECK (salary_min <= salary_max)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opportunities');
    }
};
