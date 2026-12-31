<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cultural_event_id')->constrained('cultural_events')->cascadeOnDelete();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('certificate_number', 50)->unique();
            $table->string('student_name', 150);
            $table->string('event_name', 150);
            $table->date('event_date');
            $table->string('organizer_name', 150);

            $table->timestamp('issued_at');
            $table->timestamp('reissued_at')->nullable();
            $table->unsignedInteger('reissue_count')->default(0);

            $table->string('status', 20)->default('valid'); // valid | revoked
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();

            $table->timestamps();

            $table->unique(['cultural_event_id', 'user_id']);
            $table->index(['status', 'issued_at']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
