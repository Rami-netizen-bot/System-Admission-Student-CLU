<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
    $table->string('nationality', 50)->nullable()->after('dob');
    $table->string('id_number', 30)->nullable()->unique()->after('nationality');
    $table->string('province', 100)->nullable()->after('email');
    $table->string('guardian_name', 100)->nullable()->after('province');
    $table->string('guardian_phone', 20)->nullable()->after('guardian_name');
    $table->string('graduation_year', 10)->nullable()->after('high_school');
    $table->char('grade', 1)->nullable()->after('graduation_year');
    $table->enum('shift', ['Morning', 'Afternoon', 'Evening', 'Weekend'])->nullable()->after('program');

    $table->foreign('program_id')->references('id')->on('programs')->nullOnDelete();
    $table->foreign('intake_id')->references('id')->on('semesters')->nullOnDelete();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            //
        });
    }
};
