<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Create the first administrator account';

    public function handle(AuditLogger $audit): int
    {
        $data = ['name' => $this->ask('Name'), 'email' => $this->ask('Email'), 'password' => $this->secret('Password (8+ characters)')];

        $validator = Validator::make($data, ['name' => 'required', 'email' => 'required|email|unique:users', 'password' => ['required', Password::min(8)]]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create($data + ['role' => 'admin']);
        $audit->change(null, 'user.created', $user, null, ['email' => $user->email, 'role' => 'admin']);
        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
