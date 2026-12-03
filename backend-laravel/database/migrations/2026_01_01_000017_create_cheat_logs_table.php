<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cheat_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->enum('violation_type', ['tab_switch', 'window_blur', 'app_paused', 'split_screen']);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->boolean('is_forgiven')->default(false);
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cheat_logs');
    }
};
