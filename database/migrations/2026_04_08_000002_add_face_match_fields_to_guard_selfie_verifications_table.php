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
        if (! Schema::hasTable('guard_selfie_verifications')) {
            return;
        }

        Schema::table('guard_selfie_verifications', function (Blueprint $table): void {
            if (! Schema::hasColumn('guard_selfie_verifications', 'face_verified')) {
                $table->boolean('face_verified')->default(false)->after('image_path');
            }

            if (! Schema::hasColumn('guard_selfie_verifications', 'face_match_score')) {
                $table->decimal('face_match_score', 10, 6)->nullable()->after('face_verified');
            }

            if (! Schema::hasColumn('guard_selfie_verifications', 'face_match_threshold')) {
                $table->decimal('face_match_threshold', 10, 6)->nullable()->after('face_match_score');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('guard_selfie_verifications')) {
            return;
        }

        Schema::table('guard_selfie_verifications', function (Blueprint $table): void {
            $dropColumns = [];

            if (Schema::hasColumn('guard_selfie_verifications', 'face_verified')) {
                $dropColumns[] = 'face_verified';
            }

            if (Schema::hasColumn('guard_selfie_verifications', 'face_match_score')) {
                $dropColumns[] = 'face_match_score';
            }

            if (Schema::hasColumn('guard_selfie_verifications', 'face_match_threshold')) {
                $dropColumns[] = 'face_match_threshold';
            }

            if ($dropColumns !== []) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
