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
        Schema::create('enrollments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
    $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
    $table->string('status', 20)->default('enrolled');
    $table->dateTime('enrolled_at')->useCurrent();
    $table->dateTime('dropped_at')->nullable();
    $table->timestamps();
    $table->unique(['student_id', 'course_id']); // មិនឱ្យចុះឈ្មោះមុខវិជ្ជាដដែល ២ ដង
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
