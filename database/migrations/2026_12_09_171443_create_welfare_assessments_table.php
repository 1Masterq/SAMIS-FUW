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
        Schema::create('welfare_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('welfare_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessor_id')->constrained('users')->restrictOnDelete();
            $table->string('recommendation', 20);
            $table->decimal('recommended_amount', 12, 2)->nullable();
            $table->text('summary');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('welfare_assessments');
    }
};
