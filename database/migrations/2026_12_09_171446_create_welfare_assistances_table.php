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
        Schema::create('welfare_assistances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('welfare_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->string('assistance_type', 80);
            $table->text('description');
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('status', 20)->default('planned');
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('student_confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('welfare_assistances');
    }
};
