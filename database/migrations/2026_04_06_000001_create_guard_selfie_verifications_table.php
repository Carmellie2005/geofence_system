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
        if (Schema::hasTable('guard_selfie_verifications')) {
            return;
        }

        Schema::create('guard_selfie_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guard_id')->constrained('users')->cascadeOnDelete();
            $table->string('image_path');
            $table->timestamp('captured_at');
            $table->timestamps();
            $table->index(['guard_id', 'captured_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guard_selfie_verifications');
    }
};
