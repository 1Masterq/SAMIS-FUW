<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('counselling_appointment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('counselling_appointment_id')->constrained('counselling_appointments', 'id', 'counselling_event_appointment_fk')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event');
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['counselling_appointment_id', 'created_at'], 'counselling_event_appointment_created_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('counselling_appointment_events');
    }
};
