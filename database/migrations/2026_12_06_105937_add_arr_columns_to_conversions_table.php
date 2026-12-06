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
        Schema::table('conversions', function (Blueprint $table) {
            $table->foreignId('arr_connection_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->unsignedBigInteger('arr_entity_id')->nullable()->after('arr_connection_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('arr_connection_id');
            $table->dropColumn('arr_entity_id');
        });
    }
};
