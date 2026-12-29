<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cultural_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_name', 150);
            $table->string('category', 100);
            $table->text('description')->nullable();
            $table->date('event_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('venue', 200);
            $table->string('organizer_name', 150);
            $table->string('contact_email', 150);
            $table->string('contact_number', 20);
            $table->string('status', 30)->default('Upcoming');
            $table->timestamps();

            $table->index('event_date');
            $table->index('status');
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cultural_events');
    }
};
