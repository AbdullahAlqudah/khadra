<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class CreateSuperAdmin extends Command
{
    protected $signature = 'khadra:create-super-admin';

    protected $description = 'Create a KHADRA super administrator securely';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Full name'));

        $email = Str::lower(
            trim((string) $this->ask('Email address'))
        );

        $password = $this->secret('Password');

        $confirmation = $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'min:2', 'max:150'],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'password' => [
                'required',
                'confirmed',
                Password::min(12)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (strlen($password) > 72) {
            $this->error('Password must not exceed 72 bytes.');

            return self::FAILURE;
        }

        $role = Role::query()
            ->where('name', 'super_admin')
            ->where('guard_name', 'web')
            ->first();

        if (!$role) {
            $this->error('Super admin role does not exist.');

            return self::FAILURE;
        }

        if (!$this->confirm(
            "Create a privileged administrator for {$email}?"
        )) {
            return self::FAILURE;
        }

        $user = DB::transaction(function () use (
            $name,
            $email,
            $password,
            $role
        ) {
            $user = new User();

            $user->forceFill([
                'public_id' => (string) Str::ulid(),
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'status' => 'active',
                'email_verified_at' => now(),
            ]);

            $user->save();

            $user->assignRole($role);

            return $user;
        }, 3);

        $this->info('Super administrator created successfully.');

        $this->table(
            ['Field', 'Value'],
            [
                ['Public ID', $user->public_id],
                ['Name', $user->name],
                ['Email', $user->email],
                ['Role', 'super_admin'],
                ['Status', 'active'],
            ]
        );

        $this->warn(
            'Enable two-factor authentication before accessing administration.'
        );

        return self::SUCCESS;
    }
}