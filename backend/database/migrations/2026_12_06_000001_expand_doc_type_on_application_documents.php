<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE application_documents MODIFY COLUMN doc_type ENUM('national_id','certificate','transcript','photo','family_book','birth_certificate') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE application_documents MODIFY COLUMN doc_type ENUM('national_id','certificate','transcript','photo') NOT NULL");
    }
};
