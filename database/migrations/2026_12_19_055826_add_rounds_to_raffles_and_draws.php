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
        Schema::table('raffles', function (Blueprint $table) {
            $table->unsignedInteger('current_round')->default(1)->after('status');
        });

        Schema::table('draws', function (Blueprint $table) {
            $table->unsignedInteger('round')->default(1)->after('entry_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('draws', function (Blueprint $table) {
            $table->dropColumn('round');
        });

        Schema::table('raffles', function (Blueprint $table) {
            $table->dropColumn('current_round');
        });
    }
};
