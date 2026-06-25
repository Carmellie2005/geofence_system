<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('checkpoints')) {
            return;
        }

        Schema::table('checkpoints', function (Blueprint $table): void {
            if (! Schema::hasColumn('checkpoints', 'building_type')) {
                $table->string('building_type', 50)
                    ->default('building')
                    ->after('description');
            }

            if (! Schema::hasColumn('checkpoints', 'map_icon')) {
                $table->string('map_icon', 50)
                    ->default('building')
                    ->after('building_type');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('checkpoints')) {
            return;
        }

        Schema::table('checkpoints', function (Blueprint $table): void {
            $dropColumns = [];

            if (Schema::hasColumn('checkpoints', 'building_type')) {
                $dropColumns[] = 'building_type';
            }

            if (Schema::hasColumn('checkpoints', 'map_icon')) {
                $dropColumns[] = 'map_icon';
            }

            if ($dropColumns !== []) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
