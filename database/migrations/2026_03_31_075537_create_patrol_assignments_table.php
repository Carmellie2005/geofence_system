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
        if (Schema::hasTable('patrol_assignments')) {
            return;
        }

        Schema::create('patrol_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guard_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('checkpoint_id')->constrained()->cascadeOnDelete();
            $table->date('assignment_date');
            $table->string('shift_label', 40)->default('Regular Shift');
            $table->time('window_start')->nullable();
            $table->time('window_end')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['guard_id', 'checkpoint_id', 'assignment_date'], 'patrol_assignment_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patrol_assignments');
    }
};
