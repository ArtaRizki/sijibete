<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->index('school_id', 'students_school_id_idx');
            $table->index(['school_id', 'nisn'], 'students_school_id_nisn_idx');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'nisn']);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->unique(['school_id', 'nisn']);
            $table->dropIndex('students_school_id_nisn_idx');
            $table->dropIndex('students_school_id_idx');
        });
    }
};
