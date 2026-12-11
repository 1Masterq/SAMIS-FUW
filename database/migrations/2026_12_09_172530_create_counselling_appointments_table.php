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
        Schema::create('counselling_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('availability_slot_id')->unique()->constrained('counselling_availability_slots')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('counsellor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('counselling_categories')->restrictOnDelete();
            $table->longText('student_message')->nullable();
            $table->string('status', 24)->default('scheduled')->index();
            $table->timestamps();
            $table->index(['student_id', 'status'], 'counselling_appointment_student_status_index');
            $table->index(['counsellor_id', 'status'], 'counselling_appointment_counsellor_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('counselling_appointments');
    }
};
