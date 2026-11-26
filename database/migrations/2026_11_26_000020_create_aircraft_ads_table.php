<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aircraft_ads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->string('ac_reg', 50);
            $table->string('ad_no', 100);
            $table->string('daao', 100)->nullable();
            $table->date('effective_date')->nullable();
            $table->string('asb_sb_ref', 150)->nullable();
            $table->text('description');
            $table->string('last_compliance_hrs', 50)->nullable();
            $table->string('last_compliance_cyc', 50)->nullable();
            $table->date('last_compliance_date')->nullable();
            $table->string('repeat_interval', 150)->nullable();
            $table->string('next_due', 150)->nullable();
            $table->string('remaining', 150)->nullable();
            $table->string('status', 30)->default('OPEN');
            $table->text('remarks')->nullable();
            $table->foreignId('jobcard_id')->nullable()->constrained('job_cards')->nullOnDelete();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aircraft_id', 'status']);
            $table->index('ad_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aircraft_ads');
    }
};
