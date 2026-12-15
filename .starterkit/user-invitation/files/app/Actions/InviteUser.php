<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

final class InviteUser {
    use AsAction;

    /**
     * Creates a user with an unusable random password and mails them the link to set their own:
     * the administrator never chooses or sees a password.
     */
    public function handle(string $first_name, string $last_name, string $email): User {
        $user = DB::transaction(fn (): User => User::query()->create([
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'password' => Str::password(64),
        ]));

        SendUserInvitation::run($user);

        return $user;
    }
}
