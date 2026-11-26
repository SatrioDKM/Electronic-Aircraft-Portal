<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('part_histories', function (Blueprint $table) {
            $table->string('action', 50)->change();
        });
    }

    public function down(): void
    {
        Schema::table('part_histories', function (Blueprint $table) {
            $table->enum('action', ['Installed', 'Removed', 'Overhauled'])->change();
        });
    }
};
