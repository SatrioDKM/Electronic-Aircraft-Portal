<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technical_documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('doc_number');
            $table->enum('category', [
                'Job Card',
                'Part Certificate',
                'Modifikasi',
                'AD-SB',
                'Quality-Control',
                'Quality-Std',
                'Quality-Audit',
            ]);
            $table->foreignId('aircraft_id')->nullable()->constrained('aircrafts')->nullOnDelete();
            $table->foreignId('part_id')->nullable()->constrained('parts')->nullOnDelete();
            $table->foreignId('job_card_id')->nullable()->constrained('job_cards')->nullOnDelete();
            $table->enum('compliance_status', ['Open', 'In Progress', 'Complied', 'Approved'])->default('Open');
            $table->string('file_path');
            $table->string('file_name');
            $table->integer('version')->default(1);
            $table->date('expiry_date')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technical_documents');
    }
};
