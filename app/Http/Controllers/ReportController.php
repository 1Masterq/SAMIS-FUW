<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const REPORTS = [
        'organisations' => [
            'title' => 'Organisation registration',
            'permission' => 'organisations.view',
            'table' => 'organisations',
            'category_table' => 'organisation_categories',
            'date_column' => 'organisations.created_at',
        ],
        'events' => [
            'title' => 'Events',
            'permission' => 'events.view',
            'table' => 'events',
            'category_table' => 'event_categories',
            'date_column' => 'events.starts_at',
        ],
        'disciplinary' => [
            'title' => 'Disciplinary cases',
            'permission' => 'disciplinary.view_all',
            'table' => 'disciplinary_cases',
            'category_table' => 'disciplinary_categories',
            'date_column' => 'disciplinary_cases.created_at',
        ],
        'scholarships' => [
            'title' => 'Scholarship applications',
            'permission' => 'scholarships.view',
            'table' => 'scholarship_applications',
            'category_table' => 'scholarship_categories',
            'category_column' => 'scholarship_opportunities.category_id',
            'date_column' => 'scholarship_applications.submitted_at',
        ],
        'welfare' => [
            'title' => 'Welfare assistance',
            'permission' => 'welfare.view',
            'table' => 'welfare_requests',
            'category_table' => 'welfare_categories',
            'date_column' => 'welfare_requests.submitted_at',
        ],
        'counselling' => [
            'title' => 'Counselling appointments',
            'permission' => 'counselling.statistics.view',
            'table' => 'counselling_appointments',
            'category_table' => 'counselling_categories',
            'date_column' => 'counselling_availability_slots.starts_at',
        ],
        'feedback' => [
            'title' => 'Feedback submissions',
            'permission' => 'feedback.view',
            'table' => 'feedback_submissions',
            'category_table' => 'feedback_categories',
            'date_column' => 'feedback_submissions.created_at',
        ],
    ];

    /**
     * @return View
     */
    public function index(Request $request)
    {
        return view('reports.index', [
            'reports' => collect(self::REPORTS)
                ->filter(fn (array $report): bool => $request->user()->hasPermission($report['permission']))
                ->map(fn (array $report, string $key): array => [
                    'key' => $key,
                    'title' => $report['title'],
                    'statuses' => $this->statusesFor($key),
                ])
                ->values(),
        ]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        $user = $request->user();
        $this->authorizeReport($user, self::REPORTS[$report]['permission']);

        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in($this->statusesFor($report))],
        ]);

        $rows = $this->aggregate($report, $validated)->get();
        $filename = 'samis-'.$report.'-report-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                throw new \RuntimeException('Unable to open the report output stream.');
            }

            fputcsv($stream, ['Category', 'Status', 'Count']);
            foreach ($rows as $row) {
                fputcsv($stream, [$row->category, $row->status, (int) $row->record_count]);
            }
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function aggregate(string $report, array $filters): Builder
    {
        $definition = self::REPORTS[$report];
        $table = $definition['table'];

        $query = DB::table($table)
            ->when($report === 'scholarships', fn (Builder $query) => $query->leftJoin(
                'scholarship_opportunities',
                'scholarship_applications.scholarship_opportunity_id',
                '=',
                'scholarship_opportunities.id',
            ))
            ->leftJoin(
                $definition['category_table'],
                $definition['category_column'] ?? $table.'.category_id',
                '=',
                $definition['category_table'].'.id',
            )
            ->selectRaw(
                "COALESCE({$definition['category_table']}.label, 'Uncategorized') as category, {$table}.status as status, COUNT(*) as record_count",
            )
            ->groupBy('category', $table.'.status')
            ->orderBy('category')
            ->orderBy($table.'.status');

        if ($report === 'counselling') {
            $query->leftJoin(
                'counselling_availability_slots',
                'counselling_appointments.availability_slot_id',
                '=',
                'counselling_availability_slots.id',
            );
        }

        if (isset($filters['date_from'])) {
            $query->whereDate($definition['date_column'], '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate($definition['date_column'], '<=', $filters['date_to']);
        }

        if (isset($filters['status'])) {
            $query->where($table.'.status', $filters['status']);
        }

        return $query;
    }

    /**
     * @return list<string>
     */
    private function statusesFor(string $report): array
    {
        return match ($report) {
            'organisations' => ['submitted', 'awaiting_approval', 'approved', 'rejected', 'suspended', 'deregistered', 'changes_requested'],
            'events' => ['submitted', 'awaiting_approval', 'approved', 'rejected', 'cancelled', 'completed', 'changes_requested'],
            'disciplinary' => ['reported', 'under_review', 'assigned', 'investigation_ongoing', 'awaiting_response', 'hearing_scheduled', 'committee_review', 'decision_pending', 'appealed', 'closed', 'dismissed'],
            'scholarships' => ['submitted', 'under_review', 'awarded', 'rejected'],
            'welfare' => ['submitted', 'assigned', 'recommended', 'approved', 'rejected', 'assistance_in_progress', 'completed'],
            'counselling' => ['scheduled', 'completed', 'missed', 'cancelled'],
            'feedback' => ['submitted', 'assigned', 'investigating', 'escalated', 'resolved'],
            default => [],
        };
    }

    private function authorizeReport(User $user, string $permission): void
    {
        abort_unless(
            $user->hasPermission('reports.view')
                && $user->hasPermission('reports.export')
                && $user->hasPermission($permission),
            403,
        );
    }
}
