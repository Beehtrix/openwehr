<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Eltern der Abteilung" as target group of a Termin (e.g. an Elternabend), and the parents' own
 * Rückmeldung for themselves – apart from kal_responses, where guardian_status answers for the child.
 * One answer per parent address (siblings share it), keyed by its HMAC (App\Support\Audience::parentHash).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kal_event_parent_group', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained('kal_events')->cascadeOnDelete();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->primary(['event_id', 'group_id']);
        });

        Schema::create('kal_parent_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('kal_events')->cascadeOnDelete();
            $table->string('parent_hash', 64);
            $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
            $table->string('name', 150);
            $table->string('status', 10);
            $table->string('comment', 500)->nullable();
            $table->timestampsTz();
            $table->unique(['event_id', 'parent_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kal_parent_responses');
        Schema::dropIfExists('kal_event_parent_group');
    }
};
