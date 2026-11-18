<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained('parts')->cascadeOnDelete();
            $table->foreignId('aircraft_id')->nullable()->constrained('aircrafts')->nullOnDelete();
            $table->enum('action', ['Installed', 'Removed', 'Overhauled']);
            $table->decimal('fh_at_event', 10, 2);
            $table->integer('fc_at_event');
            $table->text('remarks')->nullable();
            $table->date('event_date');
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_histories');
    }
};
