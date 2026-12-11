<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Venue;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(): View
    {
        return view('admin.venues.index', [
            'venues' => Venue::query()->orderBy('building')->orderBy('name')->paginate(25),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('venues', 'name')],
            'building' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($validated, $request, $auditLogger): void {
            $venue = Venue::create([
                ...$validated,
                'is_active' => true,
            ]);
            $auditLogger->record($request->user(), 'venue.created', $venue);
        });

        return back()->with('status', 'Venue added.');
    }

    public function update(Request $request, Venue $venue, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $previousAvailability = $venue->is_active;
        DB::transaction(function () use ($validated, $venue, $request, $auditLogger, $previousAvailability): void {
            $venue->update($validated);
            $auditLogger->record($request->user(), 'venue.availability_changed', $venue, [
                'changed_fields' => $previousAvailability === $venue->is_active ? [] : ['is_active'],
            ]);
        });

        return back()->with('status', 'Venue availability updated.');
    }
}
