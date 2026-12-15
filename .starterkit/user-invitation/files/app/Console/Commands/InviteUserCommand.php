<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\InviteUser;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\text;

#[Signature('users:invite {--first-name= : First name} {--last-name= : Last name} {--email= : Email address}')]
#[Description('Create a user and mail them a link to set their own password')]
final class InviteUserCommand extends Command {
    public function handle(): int {
        $first_name = (string) ($this->option('first-name') ?? text('First name', required: true));
        $last_name = (string) ($this->option('last-name') ?? text('Last name', required: true));
        $email = (string) ($this->option('email') ?? text('Email', required: true, validate: ['email' => 'required|email']));

        if (User::query()->whereRaw('lower(email) = ?', [mb_strtolower($email)])->exists()) {
            $this->components->error("A user with the email {$email} already exists.");

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['first_name' => $first_name, 'last_name' => $last_name, 'email' => $email],
            ['first_name' => 'required', 'last_name' => 'required', 'email' => 'required|email'],
        );

        if ($validator->fails()) {
            $this->components->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = InviteUser::run($first_name, $last_name, $email);

        $this->components->info("Invitation sent to {$user->email}.");

        return self::SUCCESS;
    }
}
