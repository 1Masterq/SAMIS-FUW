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
        Schema::create('counselling_availability_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('counsellor_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->index();
            $table->string('location')->nullable();
            $table->string('status', 20)->default('available')->index();
            $table->timestamps();
            $table->index(['counsellor_id', 'status', 'starts_at'], 'counselling_slot_counsellor_status_time_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('counselling_availability_slots');
    }
};
