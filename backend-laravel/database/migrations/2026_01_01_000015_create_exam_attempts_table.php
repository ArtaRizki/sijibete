<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_schedule_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedTinyInteger('attempt_number')->default(1);
            $table->json('question_order_json');
            $table->string('device_fingerprint')->nullable();
            $table->string('active_session_token')->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('expires_at')->useCurrent();
            $table->timestamp('submitted_at')->nullable();
            $table->enum('status', ['in_progress', 'submitted', 'force_submitted'])->default('in_progress');
            $table->unsignedTinyInteger('violation_count')->default(0);
            $table->boolean('is_locked')->default(false);
            $table->decimal('total_score', 6, 2)->default(0);
            $table->boolean('is_passed')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['exam_schedule_id', 'student_id', 'attempt_number'], 'exam_attempt_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};
