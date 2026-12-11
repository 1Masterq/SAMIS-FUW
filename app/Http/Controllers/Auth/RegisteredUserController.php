<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $role = Role::query()->where('name', 'student')->first();

        if (! $role) {
            throw (new ModelNotFoundException)->setModel(Role::class, ['student']);
        }

        $data = $request->validated();
        $user = DB::transaction(function () use ($data, $role, $auditLogger): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => Str::lower($data['email']),
                'password' => $data['password'],
                'status' => User::STATUS_PENDING,
            ]);

            $user->studentProfile()->create([
                'student_number' => $data['student_number'],
            ]);
            $user->roles()->attach($role, ['assigned_at' => now()]);
            $auditLogger->record($user, 'account.registered', $user, ['status' => $user->status]);

            return $user;
        });

        return redirect()->route('login')->with(
            'status',
            'Registration received. Your account must be activated before you can sign in.',
        );
    }
}
