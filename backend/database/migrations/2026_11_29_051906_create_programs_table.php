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
      Schema::create('programs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('department_id')->constrained('departments')->cascadeOnUpdate()->restrictOnDelete();
    $table->string('name', 100);
    $table->enum('degree_level', ['associate', 'bachelor', 'master']);
    $table->integer('duration_months');
    $table->string('status', 20)->default('active');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
