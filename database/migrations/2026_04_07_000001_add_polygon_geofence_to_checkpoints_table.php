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
        if (! Schema::hasTable('checkpoints')) {
            return;
        }

        Schema::table('checkpoints', function (Blueprint $table): void {
            if (! Schema::hasColumn('checkpoints', 'geofence_type')) {
                $table->string('geofence_type')->default('circle')->after('geofence_radius_m');
            }

            if (! Schema::hasColumn('checkpoints', 'geofence_polygon')) {
                $table->json('geofence_polygon')->nullable()->after('geofence_type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('checkpoints')) {
            return;
        }

        Schema::table('checkpoints', function (Blueprint $table): void {
            $dropColumns = [];

            if (Schema::hasColumn('checkpoints', 'geofence_type')) {
                $dropColumns[] = 'geofence_type';
            }

            if (Schema::hasColumn('checkpoints', 'geofence_polygon')) {
                $dropColumns[] = 'geofence_polygon';
            }

            if ($dropColumns !== []) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
