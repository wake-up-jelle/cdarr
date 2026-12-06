<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('arr_path_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arr_connection_id')->constrained()->cascadeOnDelete();
            $table->string('remote_path');
            $table->string('local_path');
            $table->timestamps();

            $table->unique(['arr_connection_id', 'remote_path']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arr_path_mappings');
    }
};
