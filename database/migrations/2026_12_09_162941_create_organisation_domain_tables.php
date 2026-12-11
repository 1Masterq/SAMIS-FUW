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
        Schema::create('organisation_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('organisations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('organisation_categories')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('registration_code')->unique();
            $table->string('name');
            $table->text('purpose');
            $table->string('faculty')->nullable();
            $table->string('department')->nullable();
            $table->string('adviser_name')->nullable();
            $table->string('status', 32)->default('submitted')->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['category_id', 'status']);
        });

        Schema::create('organisation_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('stage', 32);
            $table->string('decision', 32);
            $table->text('comments')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['organisation_id', 'created_at']);
        });

        Schema::create('organisation_renewals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('academic_year', 32);
            $table->string('status', 32)->default('submitted')->index();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamps();
            $table->unique(['organisation_id', 'academic_year'], 'organisation_renewal_year_unique');
        });

        Schema::create('organisation_executives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('position', 100);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('status', 24)->default('active')->index();
            $table->timestamps();
            $table->unique(['organisation_id', 'user_id', 'position'], 'organisation_executive_assignment_unique');
            $table->index(['user_id', 'status'], 'organisation_executive_user_status_index');
        });

        Schema::create('organisation_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 24)->default('pending')->index();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['organisation_id', 'user_id'], 'organisation_membership_user_unique');
            $table->index(['user_id', 'status'], 'organisation_membership_user_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organisation_memberships');
        Schema::dropIfExists('organisation_executives');
        Schema::dropIfExists('organisation_renewals');
        Schema::dropIfExists('organisation_reviews');
        Schema::dropIfExists('organisations');
        Schema::dropIfExists('organisation_categories');
    }
};
