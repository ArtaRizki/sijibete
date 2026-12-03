<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_schedule_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('override_type', ['susulan', 'remedial', 'extra_time']);
            $table->unsignedInteger('extra_minutes')->default(0);
            $table->timestamp('custom_start_at')->nullable();
            $table->timestamp('custom_end_at')->nullable();
            $table->string('reason');
            $table->foreignId('approved_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_schedule_overrides');
    }
};
