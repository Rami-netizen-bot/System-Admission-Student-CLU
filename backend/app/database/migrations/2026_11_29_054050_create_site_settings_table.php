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
Schema::create('site_settings', function (Blueprint $table) {
    $table->id();
    $table->string('name_en', 150);
    $table->string('name_km', 150);
    $table->string('contact_email', 120)->nullable();
    $table->string('phone', 20)->nullable();
    $table->string('academic_year', 10);
    $table->string('default_language', 5)->default('en');
    $table->string('logo_url', 255)->nullable();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
