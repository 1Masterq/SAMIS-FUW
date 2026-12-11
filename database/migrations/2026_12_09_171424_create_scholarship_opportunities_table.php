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
        Schema::create('scholarship_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('scholarship_opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('scholarship_categories')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->text('description');
            $table->text('eligibility_criteria');
            $table->decimal('award_amount', 12, 2)->nullable();
            $table->string('academic_session', 40);
            $table->dateTime('opens_at')->index();
            $table->dateTime('closes_at')->index();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scholarship_opportunities');
        Schema::dropIfExists('scholarship_categories');
    }
};
