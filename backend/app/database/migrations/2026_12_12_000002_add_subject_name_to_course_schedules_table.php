<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('course_id')->nullable()->change();
            if (!Schema::hasColumn('course_schedules', 'subject_name')) {
                $table->string('subject_name', 150)->nullable()->after('course_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('course_schedules', function (Blueprint $table) {
            if (Schema::hasColumn('course_schedules', 'subject_name')) {
                $table->dropColumn('subject_name');
            }
        });
    }
};
