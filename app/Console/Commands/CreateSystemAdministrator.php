<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateSystemAdministrator extends Command
{
    protected $signature = 'samis:make-admin {--name=} {--email=}';

    protected $description = 'Create or reset a local SAMIS system administrator account.';

    public function handle(AuditLogger $auditLogger): int
    {
        $name = $this->option('name') ?: $this->ask('Administrator name');
        $email = Str::lower($this->option('email') ?: $this->ask('Administrator email'));
        $password = $this->secret('Administrator password');
        $confirmation = $this->secret('Confirm password');

        $validator = Validator::make(
            compact('name', 'email', 'password', 'confirmation'),
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'same:confirmation', Password::defaults()],
            ],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $role = Role::query()->where('name', 'system_administrator')->first();
        if (! $role) {
            $this->error('Access-control roles are missing. Run php artisan db:seed first.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        if ($user && ! $this->confirm('This account exists. Reset its password and activate it?')) {
            return self::SUCCESS;
        }

        DB::transaction(function () use ($name, $email, $password, $role, $auditLogger, &$user): void {
            $user ??= new User;
            $user->name = $name;
            $user->email = $email;
            $user->password = $password;
            $user->status = User::STATUS_ACTIVE;
            $user->activated_at ??= now();
            $user->suspended_at = null;
            $user->deactivated_at = null;
            $user->save();

            $user->roles()->syncWithoutDetaching([
                $role->id => ['assigned_at' => now()],
            ]);
            $auditLogger->record(null, 'account.system_admin_bootstrapped', $user);
        });

        $this->info('System administrator account is ready. The password was not displayed.');

        return self::SUCCESS;
    }
}
