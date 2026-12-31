<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cultural_events', function (Blueprint $table) {
            $table->foreignId('organizer_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->unsignedInteger('capacity')->default(100)->after('venue');
            $table->string('approval_status', 20)->default('pending')->after('status');
            $table->foreignId('reviewed_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->text('rejection_reason')->nullable()->after('reviewed_at');

            $table->index(['approval_status', 'event_date']);
        });

        // Events that existed before the approval workflow stay visible.
        DB::table('cultural_events')->update([
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('cultural_events', function (Blueprint $table) {
            $table->dropIndex(['approval_status', 'event_date']);
            $table->dropConstrainedForeignId('organizer_id');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['capacity', 'approval_status', 'reviewed_at', 'rejection_reason']);
        });
    }
};
