<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Für wen?" also for Kameraden picked by name (e.g. a Wettkampfgruppe), like in the Kalender */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ud_services', function (Blueprint $table) {
            $table->json('user_ids')->nullable()->after('function_ids');
        });
    }

    public function down(): void
    {
        Schema::table('ud_services', function (Blueprint $table) {
            $table->dropColumn('user_ids');
        });
    }
};
