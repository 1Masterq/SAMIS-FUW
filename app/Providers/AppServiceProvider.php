<?php

namespace App\Providers;

use App\Models\CounsellingAppointment;
use App\Models\CounsellingAvailabilitySlot;
use App\Models\CounsellingNote;
use App\Models\DisciplinaryCase;
use App\Models\DisciplinaryDecision;
use App\Models\Document;
use App\Models\Event;
use App\Models\FeedbackSubmission;
use App\Models\Organisation;
use App\Models\OrganisationExecutive;
use App\Models\OrganisationMembership;
use App\Models\OrganisationRenewal;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipOpportunity;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Venue;
use App\Models\WelfareCaseNote;
use App\Models\WelfareRequest;
use App\Policies\CounsellingAppointmentPolicy;
use App\Policies\DisciplinaryCasePolicy;
use App\Policies\DocumentPolicy;
use App\Policies\EventPolicy;
use App\Policies\FeedbackSubmissionPolicy;
use App\Policies\OrganisationPolicy;
use App\Policies\ScholarshipApplicationPolicy;
use App\Policies\ScholarshipOpportunityPolicy;
use App\Policies\UserPolicy;
use App\Policies\WelfareRequestPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(12)
            ->letters()
            ->mixedCase()
            ->numbers()
            ->symbols());

        RateLimiter::for('login', function (Request $request): Limit {
            $email = Str::lower((string) $request->input('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('password-reset', fn (Request $request): Limit => Limit::perMinute(3)
            ->by($request->ip()));

        RateLimiter::for('registration', fn (Request $request): Limit => Limit::perHour(15)
            ->by($request->ip()));

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Organisation::class, OrganisationPolicy::class);
        Gate::policy(OrganisationMembership::class, OrganisationPolicy::class);
        Gate::policy(OrganisationRenewal::class, OrganisationPolicy::class);
        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(DisciplinaryCase::class, DisciplinaryCasePolicy::class);
        Gate::policy(DisciplinaryDecision::class, DisciplinaryCasePolicy::class);
        Gate::policy(ScholarshipOpportunity::class, ScholarshipOpportunityPolicy::class);
        Gate::policy(ScholarshipApplication::class, ScholarshipApplicationPolicy::class);
        Gate::policy(WelfareRequest::class, WelfareRequestPolicy::class);
        Gate::policy(CounsellingAppointment::class, CounsellingAppointmentPolicy::class);
        Gate::policy(FeedbackSubmission::class, FeedbackSubmissionPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Relation::enforceMorphMap([
            'user' => User::class,
            'student_profile' => StudentProfile::class,
            'staff_profile' => StaffProfile::class,
            'organisation' => Organisation::class,
            'organisation_executive' => OrganisationExecutive::class,
            'organisation_membership' => OrganisationMembership::class,
            'organisation_renewal' => OrganisationRenewal::class,
            'event' => Event::class,
            'venue' => Venue::class,
            'disciplinary_case' => DisciplinaryCase::class,
            'scholarship_opportunity' => ScholarshipOpportunity::class,
            'scholarship_application' => ScholarshipApplication::class,
            'welfare_request' => WelfareRequest::class,
            'welfare_case_note' => WelfareCaseNote::class,
            'counselling_appointment' => CounsellingAppointment::class,
            'counselling_availability_slot' => CounsellingAvailabilitySlot::class,
            'counselling_note' => CounsellingNote::class,
            'feedback_submission' => FeedbackSubmission::class,
            'document' => Document::class,
        ]);
        Gate::define(
            'manageCounsellingAvailability',
            fn (User $user): bool => $user->hasPermission('counselling.availability.manage'),
        );
        Gate::define('permission', fn (User $user, string $permission): bool => $user->hasPermission($permission));
    }
}
