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
        Schema::table('opportunities', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->after('status');
            $table->string('review_note', 500)->nullable()->after('submitted_at');

            // The review queue: one status, oldest first.
            $table->index(['status', 'submitted_at']);
        });

        $this->allowStatuses("'draft', 'pending_review', 'rejected', 'published', 'closed', 'removed'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('opportunities')->whereIn('status', ['pending_review', 'rejected'])->update(['status' => 'draft']);
        $this->allowStatuses("'draft', 'published', 'closed', 'removed'");

        Schema::table('opportunities', function (Blueprint $table) {
            $table->dropIndex(['status', 'submitted_at']);
            $table->dropColumn(['submitted_at', 'review_note']);
        });
    }

    /**
     * SQLite, used by the quick test run, has no CHECK on this table.
     */
    private function allowStatuses(string $statuses): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE opportunities DROP CHECK opportunities_status_check');
            DB::statement("ALTER TABLE opportunities ADD CONSTRAINT opportunities_status_check CHECK (status IN ({$statuses}))");
        }
    }
};
