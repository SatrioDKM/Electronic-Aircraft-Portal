<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->nullable()->constrained('aircrafts')->nullOnDelete();
            $table->foreignId('ata_chapter_id')->constrained('ata_chapters')->cascadeOnDelete();
            $table->string('part_number');
            $table->string('serial_number');
            $table->string('name');
            $table->enum('status', ['Installed', 'Spare', 'Unserviceable'])->default('Spare');
            $table->decimal('tsn_fh', 10, 2)->default(0.00);
            $table->integer('csn_fc')->default(0);
            $table->decimal('tso_fh', 10, 2)->default(0.00);
            $table->integer('cso_fc')->default(0);
            $table->decimal('limit_fh', 10, 2)->nullable();
            $table->integer('limit_fc')->nullable();
            $table->date('expiry_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parts');
    }
};
