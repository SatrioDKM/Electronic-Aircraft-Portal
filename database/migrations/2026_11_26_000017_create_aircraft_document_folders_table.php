<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aircraft_document_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->string('code', 80);
            $table->string('name');
            $table->string('owner_division', 30);
            $table->boolean('is_view_only_for_others')->default(false);
            $table->boolean('is_missing')->default(false);
            $table->timestamps();

            $table->unique(['aircraft_id', 'code']);
            $table->index(['aircraft_id', 'owner_division']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aircraft_document_folders');
    }
};
