<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('technical_documents', function (Blueprint $table) {
            $table->foreignId('ata_chapter_id')
                ->nullable()
                ->after('category')
                ->constrained('ata_chapters')
                ->nullOnDelete();
            $table->string('category', 50)->change();
        });
    }

    public function down(): void
    {
        Schema::table('technical_documents', function (Blueprint $table) {
            $table->dropForeign(['ata_chapter_id']);
            $table->dropColumn('ata_chapter_id');
        });
    }
};
