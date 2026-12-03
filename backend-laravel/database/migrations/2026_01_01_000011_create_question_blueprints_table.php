<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_blueprints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('question_assignments')->cascadeOnDelete();
            $table->enum('question_type', ['pg', 'pg_kompleks', 'benar_salah', 'menjodohkan', 'essay']);
            $table->unsignedInteger('target_count');
            $table->decimal('weight_score', 5, 2);
            $table->enum('scoring_mode', ['exact', 'partial'])->default('partial');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_blueprints');
    }
};
