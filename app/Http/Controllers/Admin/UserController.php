<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    private const SENSITIVE_ROLES = [
        'dean_of_student_affairs',
        'welfare_officer',
        'counsellor',
        'disciplinary_committee_member',
        'assigned_investigator',
        'security_personnel',
    ];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with('roles')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($query) => $query
                    ->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search));
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $roles = Role::query()
            ->where('name', '!=', 'system_administrator')
            ->orderBy('label')
            ->get();

        return view('admin.users.index', ['users' => $users, 'roles' => $roles]);
    }

    public function create(): View
    {
        $roles = Role::query()
            ->where('name', '!=', 'system_administrator')
            ->orderBy('label')
            ->get();

        return view('admin.users.create', ['roles' => $roles]);
    }

    public function store(StoreUserRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validated();
        $role = Role::query()->where('name', $data['role'])->firstOrFail();
        abort_unless($this->canAssignRole($request->user(), $role), 403);

        DB::transaction(function () use ($data, $role, $request, $auditLogger): void {
            $user = User::create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'password' => $data['password'],
                'status' => User::STATUS_PENDING,
            ]);

            if ($role->name === 'student') {
                $user->studentProfile()->create([
                    'student_number' => $data['student_number'],
                ]);
            }

            $user->roles()->attach($role, [
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
            ]);
            $auditLogger->record($request->user(), 'account.created', $user, ['status' => $user->status]);
        });

        return redirect()->route('admin.users.index')->with(
            'status',
            'Account created. It must be activated before the user can sign in.',
        );
    }

    public function updateStatus(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', User::STATUSES)],
        ]);
        $actor = $request->user();
        abort_if($actor->is($user), 403, 'You cannot change your own account status here.');
        abort_if(
            $user->hasRole('system_administrator') && $validated['status'] !== User::STATUS_ACTIVE,
            403,
            'System administrator accounts must be managed through the local bootstrap command.',
        );

        $previousStatus = $user->status;
        $user->status = $validated['status'];
        $user->activated_at ??= $user->status === User::STATUS_ACTIVE ? now() : null;
        $user->suspended_at = $user->status === User::STATUS_SUSPENDED ? now() : null;
        $user->deactivated_at = $user->status === User::STATUS_DEACTIVATED ? now() : null;

        DB::transaction(function () use ($user, $actor, $previousStatus, $auditLogger): void {
            $user->save();
            $auditLogger->record($actor, 'account.status_changed', $user, [
                'previous_status' => $previousStatus,
                'status' => $user->status,
            ]);
        });

        return back()->with('status', 'Account status updated.');
    }

    public function updateRoles(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'string', 'distinct', 'exists:roles,name'],
        ]);

        $actor = $request->user();
        abort_if($actor->is($user) || $user->hasRole('system_administrator'), 403);

        $requestedRoles = Role::query()->whereIn('name', $validated['roles'])->get();
        $rolesToAuthorize = $requestedRoles->merge($user->roles)->unique('id');
        foreach ($rolesToAuthorize as $role) {
            abort_unless($this->canAssignRole($actor, $role), 403);
        }

        $existingIds = $user->roles()->pluck('roles.id')->all();
        $records = [];
        foreach ($requestedRoles as $role) {
            $records[$role->id] = in_array($role->id, $existingIds, true)
                ? []
                : ['assigned_by' => $actor->id, 'assigned_at' => now()];
        }

        DB::transaction(function () use ($user, $records, $actor, $requestedRoles, $auditLogger): void {
            $user->roles()->sync($records);
            $auditLogger->record($actor, 'account.roles_changed', $user, [
                'roles' => $requestedRoles->pluck('name')->all(),
            ]);
        });

        return back()->with('status', 'Account roles updated.');
    }

    private function canAssignRole(User $actor, Role $role): bool
    {
        if ($role->name === 'system_administrator') {
            return false;
        }

        $permission = in_array($role->name, self::SENSITIVE_ROLES, true)
            ? 'users.assign_sensitive_roles'
            : 'users.assign_standard_roles';

        return $actor->hasPermission($permission);
    }
}
