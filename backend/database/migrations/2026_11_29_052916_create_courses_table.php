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
   Schema::create('courses', function (Blueprint $table) {
    $table->id();
    $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
    $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
    $table->foreignId('instructor_id')->nullable()->constrained('instructors')->nullOnDelete();
    $table->string('code', 20)->unique();
    $table->string('title', 150);
    $table->integer('credits')->default(3);
    $table->integer('capacity')->default(30);
    $table->text('description')->nullable();
    $table->string('status', 20)->default('open');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
