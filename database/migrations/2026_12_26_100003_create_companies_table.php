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
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->string('industry', 100)->nullable();
            $table->string('website')->nullable();
            $table->string('city', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('verification_status', 20)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['verification_status', 'created_at']);
        });

        // SQLite, used by the quick test run, cannot add a CHECK to an existing table.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE companies ADD CONSTRAINT companies_verification_status_check CHECK (verification_status IN ('pending', 'verified', 'rejected'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
