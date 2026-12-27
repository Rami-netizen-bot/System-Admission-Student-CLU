<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('courses', 'program_id')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->foreignId('program_id')
                      ->nullable()
                      ->after('id')
                      ->constrained('programs')
                      ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('courses', 'program_id')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->dropConstrainedForeignId('program_id');
            });
        }
    }
};   