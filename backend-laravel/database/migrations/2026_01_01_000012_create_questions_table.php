<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_bank_id')->constrained('question_banks')->cascadeOnDelete();
            $table->foreignId('blueprint_id')->nullable()->constrained('question_blueprints')->nullOnDelete();
            $table->enum('question_type', ['pg', 'pg_kompleks', 'benar_salah', 'menjodohkan', 'essay']);
            $table->longText('question_text');
            $table->json('options_json')->nullable();
            $table->json('answer_key_json')->nullable();
            $table->decimal('points', 6, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
