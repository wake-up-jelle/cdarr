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
        Schema::create('conversions', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('status')->index();
            $table->json('steps')->nullable();
            $table->text('command')->nullable();
            $table->float('duration')->nullable();
            $table->float('seconds_done')->nullable();
            $table->float('speed')->nullable();
            $table->boolean('cancel_requested')->default(false);
            $table->string('output_path')->nullable();
            $table->string('recycled_path')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversions');
    }
};
