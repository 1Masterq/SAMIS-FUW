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
        Schema::create('counselling_appointment_reschedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('counselling_appointment_id')->constrained('counselling_appointments', 'id', 'counselling_reschedule_appointment_fk')->cascadeOnDelete();
            $table->foreignId('proposed_slot_id')->constrained('counselling_availability_slots')->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->text('reason')->nullable();
            $table->text('decision_notes')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
            $table->index(['counselling_appointment_id', 'status'], 'counselling_reschedule_appointment_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('counselling_appointment_reschedules');
    }
};
