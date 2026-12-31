<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cultural_event_id')->constrained('cultural_events')->cascadeOnDelete();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->unsignedTinyInteger('overall_rating');
            $table->unsignedTinyInteger('organization_rating');
            $table->unsignedTinyInteger('management_rating');
            $table->unsignedTinyInteger('experience_rating');
            $table->text('review');
            $table->text('suggestions')->nullable();

            $table->boolean('is_hidden')->default(false);
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->text('moderation_reason')->nullable();

            $table->timestamps();

            $table->unique(['cultural_event_id', 'user_id']);
            $table->index(['cultural_event_id', 'is_hidden']);
            $table->index('overall_rating');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_feedback');
    }
};
