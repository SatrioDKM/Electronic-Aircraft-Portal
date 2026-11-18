<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aircrafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_type_id')->constrained('aircraft_types')->cascadeOnDelete();
            $table->string('registration_number')->unique();
            $table->string('msn');
            $table->decimal('total_fh', 10, 2)->default(0.00);
            $table->integer('total_fc')->default(0);
            $table->enum('status', ['Serviceable', 'Under Maintenance', 'AOG'])->default('Serviceable');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aircrafts');
    }
};
