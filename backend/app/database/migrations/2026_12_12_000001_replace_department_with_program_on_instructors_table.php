<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instructors', function (Blueprint $table) {
            if (Schema::hasColumn('instructors', 'department_id')) {
                $table->dropForeign(['department_id']);
                $table->dropColumn('department_id');
            }
            if (!Schema::hasColumn('instructors', 'program_id')) {
                $table->foreignId('program_id')
                    ->after('user_id')
                    ->constrained('programs')
                    ->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('instructors', function (Blueprint $table) {
            if (Schema::hasColumn('instructors', 'program_id')) {
                $table->dropForeign(['program_id']);
                $table->dropColumn('program_id');
            }
            if (!Schema::hasColumn('instructors', 'department_id')) {
                $table->foreignId('department_id')
                    ->after('user_id')
                    ->constrained('departments')
                    ->restrictOnDelete();
            }
        });
    }
};
