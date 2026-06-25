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
        if (Schema::hasTable('patrol_logs')) {
            return;
        }

        Schema::create('patrol_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guard_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('checkpoint_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patrol_assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('patrol_schedule_id')->nullable();
            $table->unsignedBigInteger('patrol_schedule_assignment_id')->nullable();
            $table->string('qr_payload');
            $table->decimal('guard_latitude', 10, 7);
            $table->decimal('guard_longitude', 10, 7);
            $table->decimal('distance_meters', 8, 2);
            $table->enum('status', ['verified', 'rejected']);
            $table->enum('checkpoint_status', ['clear', 'issue_found'])->nullable();
            $table->string('failure_reason')->nullable();
            $table->boolean('checklist_completed')->default(false);
            $table->timestamp('scanned_at');
            $table->timestamps();

            $table->index('patrol_schedule_id');
            $table->index('patrol_schedule_assignment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patrol_logs');
    }
};
