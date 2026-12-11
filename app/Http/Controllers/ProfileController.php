<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('update', $user);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ]);

        DB::transaction(function () use ($validated, $user, $auditLogger): void {
            $changedFields = [];
            foreach ($validated as $field => $value) {
                if ($user->{$field} !== $value) {
                    $changedFields[] = $field;
                }
            }

            if (in_array('email', $changedFields, true)) {
                $user->email_verified_at = null;
            }

            $user->fill($validated)->save();
            $auditLogger->record($user, 'account.profile_updated', $user, [
                'changed_fields' => $changedFields,
            ]);
        });

        return back()->with('status', 'Your profile has been updated.');
    }
}
