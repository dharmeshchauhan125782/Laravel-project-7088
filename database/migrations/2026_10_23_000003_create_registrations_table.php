<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cultural_event_id')->constrained('cultural_events')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // confirmed (holds a seat) | waitlisted | cancelled
            $table->string('status', 20)->default('confirmed');

            // Random secret encoded in the QR code. Only present while confirmed.
            $table->string('qr_token', 64)->nullable()->unique();

            $table->timestamp('waitlisted_at')->nullable();   // queue order (FIFO)
            $table->timestamp('promoted_at')->nullable();     // set when moved off the waitlist
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('attended_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Database-level guarantee: one registration row per student per event.
            $table->unique(['cultural_event_id', 'user_id']);
            $table->index(['cultural_event_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
