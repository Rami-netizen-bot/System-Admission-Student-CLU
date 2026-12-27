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
       Schema::create('add_drop_periods', function (Blueprint $table) {
    $table->id();
    $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
    $table->dateTime('open_at');
    $table->dateTime('close_at');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('add_drop_periods');
    }
};
