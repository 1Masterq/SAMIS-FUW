<?php

namespace App\Http\Controllers;

use App\Models\CounsellingAppointment;
use App\Models\DisciplinaryCase;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipOpportunity;
use App\Models\WelfareRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $cards = [];

        if ($user->hasPermission('organisations.view') || $user->hasPermission('organisations.manage')) {
            $cards[] = [
                'label' => 'Registered organisations',
                'value' => Organisation::query()->where('status', 'approved')->count(),
                'url' => route('organisations.index'),
            ];
            $cards[] = [
                'label' => 'Organisation approvals',
                'value' => Organisation::query()->whereIn('status', ['submitted', 'awaiting_approval'])->count(),
                'url' => route('organisations.index'),
            ];
        }

        if ($user->hasPermission('events.view') || $user->hasPermission('events.manage')) {
            $cards[] = [
                'label' => 'Pending event reviews',
                'value' => Event::query()->whereIn('status', ['submitted', 'awaiting_approval'])->count(),
                'url' => route('events.index'),
            ];
        } elseif ($user->hasPermission('events.submit')) {
            $cards[] = [
                'label' => 'Your event submissions',
                'value' => Event::query()->where('created_by', $user->id)->count(),
                'url' => route('events.index'),
            ];
        }

        if ($user->hasPermission('disciplinary.view_all')) {
            $cards[] = [
                'label' => 'Active disciplinary cases',
                'value' => DisciplinaryCase::query()->whereIn('status', [
                    'reported', 'under_review', 'assigned', 'investigation_ongoing', 'awaiting_response',
                    'hearing_scheduled', 'committee_review', 'decision_pending', 'appealed',
                ])->count(),
                'url' => route('disciplinary.index'),
            ];
        } elseif ($user->hasPermission('disciplinary.view_assigned')) {
            $cards[] = [
                'label' => 'Cases assigned to you',
                'value' => DisciplinaryCase::query()->where('assigned_investigator_id', $user->id)->count(),
                'url' => route('disciplinary.index'),
            ];
        }

        if ($user->hasPermission('scholarships.view') || $user->hasPermission('scholarships.create')) {
            $cards[] = [
                'label' => 'Open scholarship opportunities',
                'value' => ScholarshipOpportunity::query()
                    ->where('status', 'published')
                    ->where('closes_at', '>=', now())
                    ->count(),
                'url' => route('scholarships.index'),
            ];
        } elseif ($user->hasPermission('scholarships.apply')) {
            $cards[] = [
                'label' => 'Your scholarship applications',
                'value' => ScholarshipApplication::query()->where('applicant_id', $user->id)->count(),
                'url' => route('scholarships.index'),
            ];
        }

        if ($user->hasPermission('welfare.view')) {
            $cards[] = [
                'label' => 'Welfare requests to review',
                'value' => WelfareRequest::query()->whereIn('status', ['submitted', 'recommended'])->count(),
                'url' => route('welfare.index'),
            ];
        } elseif ($user->hasPermission('welfare.assess')) {
            $cards[] = [
                'label' => 'Welfare requests assigned',
                'value' => WelfareRequest::query()->where('assigned_officer_id', $user->id)
                    ->whereIn('status', ['assigned', 'recommended'])
                    ->count(),
                'url' => route('welfare.index'),
            ];
        } elseif ($user->hasPermission('welfare.request')) {
            $cards[] = [
                'label' => 'Your welfare requests',
                'value' => WelfareRequest::query()->where('student_id', $user->id)->count(),
                'url' => route('welfare.index'),
            ];
        }

        if ($user->hasPermission('counselling.appointments.view')) {
            $cards[] = [
                'label' => 'Upcoming counselling appointments',
                'value' => CounsellingAppointment::query()->where('counsellor_id', $user->id)
                    ->where('status', 'scheduled')
                    ->whereHas('availabilitySlot', fn ($query) => $query->where('starts_at', '>=', now()))
                    ->count(),
                'url' => route('counselling.index'),
            ];
        } elseif ($user->hasPermission('counselling.book')) {
            $cards[] = [
                'label' => 'Your counselling appointments',
                'value' => CounsellingAppointment::query()->where('student_id', $user->id)
                    ->where('status', 'scheduled')->count(),
                'url' => route('counselling.index'),
            ];
        }

        return view('dashboard', [
            'user' => $user,
            'roles' => $user->roles()->orderBy('label')->get(),
            'cards' => $cards,
            'unreadNotificationCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
