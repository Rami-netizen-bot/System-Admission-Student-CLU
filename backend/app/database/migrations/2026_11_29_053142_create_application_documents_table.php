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
      Schema::create('application_documents', function (Blueprint $table) {
    $table->id();
    $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
    $table->enum('doc_type', ['national_id', 'certificate', 'transcript', 'photo']);
    $table->string('file_url', 255);
    $table->string('status', 20)->default('pending');
    $table->foreignId('verified_by')->nullable()->constrained('users', 'user_id')->nullOnDelete();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_documents');
    }
};
