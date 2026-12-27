<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->string('application_no')->unique(); // e.g., ADM-2026-0001
            $table->string('student_name');
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->date('dob')->nullable();
            $table->string('phone', 30);
            $table->string('email');
            $table->string('high_school')->nullable();
            $table->string('program'); // Chosen department/program name
            $table->unsignedBigInteger('program_id')->nullable();
            $table->unsignedBigInteger('intake_id')->nullable();
            $table->enum('status', ['pending', 'under_review', 'approved', 'rejected'])
                  ->default('pending');

            // References user_id on the users table
            $table->foreignId('decided_by')
                  ->nullable()
                  ->constrained('users', 'user_id')
                  ->nullOnDelete();

            $table->timestamp('decided_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admissions');
    }
};