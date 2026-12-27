<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('course_schedules', 'degree_level')) {
                $table->string('degree_level', 30)->default('bachelor')->after('classroom_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('course_schedules', function (Blueprint $table) {
            if (Schema::hasColumn('course_schedules', 'degree_level')) {
                $table->dropColumn('degree_level');
            }
        });
    }
};
