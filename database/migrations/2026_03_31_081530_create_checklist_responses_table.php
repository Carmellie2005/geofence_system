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
        if (Schema::hasTable('checklist_responses')) {
            return;
        }

        Schema::create('checklist_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_log_id')->constrained()->cascadeOnDelete();
            $table->foreignId('checklist_item_id')->constrained()->cascadeOnDelete();
            $table->boolean('response')->default(false);
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(['patrol_log_id', 'checklist_item_id'], 'checklist_response_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checklist_responses');
    }
};
