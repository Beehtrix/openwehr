<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Für wen?" like in the Kalender: besides Abteilungen also Funktionen (with sub-functions) and Kameraden picked by name */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('an_forms', function (Blueprint $table) {
            $table->jsonb('function_ids')->nullable()->after('group_ids');
            $table->jsonb('user_ids')->nullable()->after('function_ids');
        });
    }

    public function down(): void
    {
        Schema::table('an_forms', function (Blueprint $table) {
            $table->dropColumn(['function_ids', 'user_ids']);
        });
    }
};
