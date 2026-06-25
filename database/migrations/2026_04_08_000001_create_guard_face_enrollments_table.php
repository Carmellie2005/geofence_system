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
        if (Schema::hasTable('guard_face_enrollments')) {
            return;
        }

        Schema::create('guard_face_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guard_id')->constrained('users')->cascadeOnDelete();
            $table->string('image_path');
            $table->boolean('is_active')->default(true);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guard_face_enrollments');
    }
};
