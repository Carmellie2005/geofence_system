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
        if (Schema::hasTable('patrol_schedule_assignments')) {
            return;
        }

        Schema::create('patrol_schedule_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guard_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('checkpoint_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence_order')->default(1);
            $table->time('window_start')->nullable();
            $table->time('window_end')->nullable();
            $table->enum('status', ['pending', 'completed', 'missed'])->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['patrol_schedule_id', 'guard_id', 'checkpoint_id'],
                'schedule_assignment_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patrol_schedule_assignments');
    }
};
