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
   Schema::create('application_histories', function (Blueprint $table) {
    $table->id();
    $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
    $table->string('event', 100);
    $table->foreignId('actor_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
    $table->timestamps();
}); 
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_histories');
    }
};
