<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_package_id')->constrained('work_packages')->cascadeOnDelete();
            $table->foreignId('ata_chapter_id')->constrained('ata_chapters')->cascadeOnDelete();
            $table->string('jc_number');
            $table->string('task_title');
            $table->enum('status', ['Pending', 'In Progress', 'Completed', 'Inspected'])->default('Pending');
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_cards');
    }
};
