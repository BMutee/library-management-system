<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class BootstrapLibraryAdmin extends Command
{
    protected $signature = 'library:bootstrap-admin';

    protected $description = 'Create the first verified library administrator';

    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->components->error('Admin bootstrap is only allowed before the first user is created.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Administrator name'));
        $email = mb_strtolower(trim((string) $this->ask('Administrator email')));
        $password = $this->secret('Choose a password');
        $passwordConfirmation = $this->secret('Confirm the password');

        if (! is_string($password) || ! is_string($passwordConfirmation) || ! hash_equals($password, $passwordConfirmation)) {
            $this->components->error('The password confirmation does not match.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => [
                    'required',
                    Password::min(12)->mixedCase()->letters()->numbers()->symbols(),
                ],
            ],
        );

        if ($validator->fails()) {
            $this->components->error($validator->errors()->first());

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password): void {
            if (User::query()->exists()) {
                throw new \LogicException('A user was created while admin bootstrap was in progress.');
            }

            $user = new User([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);
            $user->forceFill([
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ])->save();
        });

        $this->components->info('The initial library administrator has been created.');

        return self::SUCCESS;
    }
}
