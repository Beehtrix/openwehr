<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The login session a push device was switched on in, so ending that session removes its push too */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_subscriptions', fn (Blueprint $table) => $table->string('session_id')->nullable()->index());
    }

    public function down(): void
    {
        Schema::table('push_subscriptions', fn (Blueprint $table) => $table->dropColumn('session_id'));
    }
};
