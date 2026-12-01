<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The same audience as in the Kalender (App\Support\Audience): besides Abteilungen and Funktionen also
 * Kameraden picked by name and "Eltern der Abteilung" (the Erziehungsberechtigten of its children).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcement_user', function (Blueprint $table) {
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['announcement_id', 'user_id']);
        });

        Schema::create('announcement_parent_group', function (Blueprint $table) {
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->primary(['announcement_id', 'group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_parent_group');
        Schema::dropIfExists('announcement_user');
    }
};
