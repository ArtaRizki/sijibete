<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_banks', function (Blueprint $table) {
            if (! Schema::hasColumn('question_banks', 'description')) {
                $table->text('description')->nullable()->after('title');
            }
            if (! Schema::hasColumn('question_banks', 'instructions')) {
                $table->text('instructions')->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('question_banks', function (Blueprint $table) {
            $table->dropColumn(['description', 'instructions']);
        });
    }
};
