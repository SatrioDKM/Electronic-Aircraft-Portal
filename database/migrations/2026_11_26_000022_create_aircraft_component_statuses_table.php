<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aircraft_component_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->string('ac_reg', 50);
            $table->string('ata', 50);
            $table->string('part_no', 100);
            $table->text('description');
            $table->string('serial_no', 100)->nullable();
            $table->string('position', 100)->nullable();
            $table->date('date_installed')->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aircraft_id', 'ata']);
            $table->index('part_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aircraft_component_statuses');
    }
};
