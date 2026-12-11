<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disciplinary_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('disciplinary_cases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('disciplinary_categories')->restrictOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('respondent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_investigator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_security_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('status', 40)->index();
            $table->boolean('is_anonymous_report')->default(false);
            $table->dateTime('incident_at')->nullable()->index();
            $table->string('location')->nullable();
            $table->text('description');
            $table->dateTime('assigned_at')->nullable();
            $table->dateTime('due_at')->nullable()->index();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('disciplinary_investigation_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('disciplinary_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('entry_type', 40)->default('progress');
            $table->text('content');
            $table->timestamps();
            $table->index(['disciplinary_case_id', 'created_at'], 'disciplinary_investigation_case_created_index');
        });

        Schema::create('disciplinary_hearings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('disciplinary_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scheduled_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('scheduled_at')->index();
            $table->string('location')->nullable();
            $table->string('status', 24)->default('scheduled');
            $table->text('attendance_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('disciplinary_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('disciplinary_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recommended_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('proposed_outcome');
            $table->text('reasoning');
            $table->text('approved_outcome')->nullable();
            $table->text('approval_notes')->nullable();
            $table->string('approval_status', 24)->default('pending');
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('disciplinary_appeals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('disciplinary_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appellant_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('grounds');
            $table->string('status', 24)->default('pending');
            $table->text('outcome')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disciplinary_appeals');
        Schema::dropIfExists('disciplinary_decisions');
        Schema::dropIfExists('disciplinary_hearings');
        Schema::dropIfExists('disciplinary_investigation_records');
        Schema::dropIfExists('disciplinary_cases');
        Schema::dropIfExists('disciplinary_categories');
    }
};
