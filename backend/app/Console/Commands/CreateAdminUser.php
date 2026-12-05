<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    protected $signature = 'peoplehub:create-admin';

    protected $description = 'Create an administrator account for the SQL Server PeopleHub database';

    public function handle(): int
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            $this->error('PeopleHub requires Microsoft SQL Server. No user was created.');
            return self::FAILURE;
        }

        $username = trim((string) $this->ask('Administrator username'));
        $email = trim((string) $this->ask('Administrator email'));
        $password = (string) $this->secret('Password (minimum 12 characters)');
        $passwordConfirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make(
            [
                'Username' => $username,
                'Email' => $email,
                'Password' => $password,
                'PasswordConfirmation' => $passwordConfirmation,
            ],
            [
                'Username' => ['required', 'string', 'max:60', 'unique:Users,Username'],
                'Email' => ['required', 'email', 'max:254', 'unique:Users,Email'],
                'Password' => ['required', 'string', 'min:12', 'max:255'],
                'PasswordConfirmation' => ['same:Password'],
            ],
            [
                'PasswordConfirmation.same' => 'The passwords do not match.',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) $this->error($message);
            return self::FAILURE;
        }

        User::create([
            'Username' => $username,
            'Email' => $email,
            'PasswordHash' => Hash::make($password),
            'Role' => 'Admin',
            'IsActive' => true,
            'MustChangePassword' => false,
        ]);

        $this->info("Administrator '{$username}' created. Sign in and add employees from PeopleHub.");
        return self::SUCCESS;
    }
}
