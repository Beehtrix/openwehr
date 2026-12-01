<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Betreuer of an Anmeldung (they see the Namensliste with the fields the organiser releases for them),
 * files at the Anmeldung (Infomappe of a superior body, packing list …) and the log of every
 * Teilnehmerliste sent by mail (who, when, to whom). Which fields Betreuer see is the flag `helper`
 * in an_forms.fields – no column needed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('an_form_helpers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('an_forms')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['form_id', 'user_id']);
        });

        Schema::create('an_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('an_forms')->cascadeOnDelete();
            $table->string('filename', 200);
            $table->string('mime', 120);
            $table->unsignedInteger('size');
            $table->text('data');                                   // base64
            $table->boolean('for_participants')->default(false);    // also for the registered participants (and their parents)
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('an_list_sends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('an_forms')->cascadeOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sent_by_name', 150);
            $table->jsonb('recipients');                            // ["Name <address>", "address", …]
            $table->unsignedSmallInteger('participants');
            $table->timestampTz('sent_at');
            $table->index(['form_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('an_list_sends');
        Schema::dropIfExists('an_files');
        Schema::dropIfExists('an_form_helpers');
    }
};
