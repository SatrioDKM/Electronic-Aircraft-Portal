<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deferred_maintenance_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->string('ac_reg', 50);
            $table->string('aml_open_dmi_no', 100)->nullable();
            $table->string('dmi_no', 100);
            $table->text('discrepancies');
            $table->date('open_date_dmi')->nullable();
            $table->string('otr_no_open', 100)->nullable();
            $table->string('sta_open_dmi', 50)->nullable();
            $table->string('mel_reff', 100)->nullable();
            $table->string('category', 20)->nullable();
            $table->date('closed_date_dmi')->nullable();
            $table->string('otr_no_closed', 100)->nullable();
            $table->string('sta_closed_dmi', 50)->nullable();
            $table->string('status', 20)->default('OPEN');
            $table->text('rectification_troubleshooting')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aircraft_id', 'status']);
            $table->index('dmi_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deferred_maintenance_items');
    }
};
