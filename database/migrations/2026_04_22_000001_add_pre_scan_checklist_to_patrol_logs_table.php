<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('patrol_logs')) {
            return;
        }

        Schema::table('patrol_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('patrol_logs', 'pre_scan_checklist')) {
                $table->json('pre_scan_checklist')->nullable()->after('failure_reason');
            }

            if (! Schema::hasColumn('patrol_logs', 'pre_scan_checklist_completed')) {
                $table->boolean('pre_scan_checklist_completed')->default(false)->after('pre_scan_checklist');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('patrol_logs')) {
            return;
        }

        Schema::table('patrol_logs', function (Blueprint $table): void {
            if (Schema::hasColumn('patrol_logs', 'pre_scan_checklist_completed')) {
                $table->dropColumn('pre_scan_checklist_completed');
            }

            if (Schema::hasColumn('patrol_logs', 'pre_scan_checklist')) {
                $table->dropColumn('pre_scan_checklist');
            }
        });
    }
};

