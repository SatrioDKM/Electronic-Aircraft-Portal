<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('technical_documents', function (Blueprint $table) {
            $table->foreignId('aircraft_document_folder_id')
                ->nullable()
                ->after('ata_chapter_id')
                ->constrained('aircraft_document_folders')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('technical_documents', function (Blueprint $table) {
            $table->dropForeign(['aircraft_document_folder_id']);
            $table->dropColumn('aircraft_document_folder_id');
        });
    }
};
