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
      Schema::create('students', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->unique()->constrained('users', 'user_id')->nullOnDelete();
    $table->foreignId('admission_id')->nullable()->unique()->constrained('admissions')->nullOnDelete();
    $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
    $table->string('student_no', 20)->unique();
    $table->string('first_name', 60);
    $table->string('last_name', 60);
    $table->enum('gender', ['Female', 'Male'])->nullable();
    $table->date('date_of_birth')->nullable();
    $table->string('nationality', 50)->default('Cambodian');
    $table->string('id_number', 30)->nullable()->unique();
    $table->string('address', 255)->nullable();
    $table->string('photo_url', 255)->nullable();
    $table->string('guardian_name', 100)->nullable();
    $table->string('guardian_phone', 20)->nullable();
    $table->string('status', 20)->default('active');
    $table->integer('max_credit')->default(18);
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
