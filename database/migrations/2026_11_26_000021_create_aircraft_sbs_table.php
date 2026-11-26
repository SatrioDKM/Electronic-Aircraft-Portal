<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aircraft_sbs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->string('ac_reg', 50);
            $table->string('ata', 50);
            $table->string('sb_no', 100);
            $table->string('related_ad_no', 100)->nullable();
            $table->text('description');
            $table->string('embodied_doc', 150)->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('jobcard_id')->nullable()->constrained('job_cards')->nullOnDelete();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aircraft_id', 'ata']);
            $table->index('sb_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aircraft_sbs');
    }
};
