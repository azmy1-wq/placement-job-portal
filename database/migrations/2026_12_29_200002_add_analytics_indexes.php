<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Both cover the admin analytics queries, so MySQL answers them from the index without reading the rows.
     */
    public function up(): void
    {
        Schema::table('applications', fn (Blueprint $table) => $table->index(['status', 'applied_at']));
        Schema::table('application_status_histories', fn (Blueprint $table) => $table
            ->index(['to_status', 'application_id', 'created_at'], 'histories_to_status_application_created_index'));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applications', fn (Blueprint $table) => $table->dropIndex(['status', 'applied_at']));
        Schema::table('application_status_histories', fn (Blueprint $table) => $table
            ->dropIndex('histories_to_status_application_created_index'));
    }
};
