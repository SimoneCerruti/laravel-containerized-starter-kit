<?php

declare(strict_types=1);

namespace App\Actions;

use Illuminate\Auth\Passwords\DatabaseTokenRepository;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Lorisleiva\Actions\Concerns\AsAction;

use function Safe\base64_decode;

final class GetUserInvitationPasswordBroker {
    use AsAction;

    /**
     * Laravel's password broker over the `password_reset_tokens` table, but with the token lifetime
     * read from `user-invitation.validity_hours` instead of `auth.passwords.*.expire`. Tokens are stored
     * hashed, are deleted once used, and creating a new one deletes the user's previous one.
     */
    public function handle(): PasswordBroker {
        $key = config()->string('app.key');

        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true);
        }

        $token_repository = new DatabaseTokenRepository(
            DB::connection(),
            Hash::getFacadeRoot(),
            config()->string('auth.passwords.users.table'),
            $key,
            config()->integer('user-invitation.validity_hours') * 3600,
        );

        $user_provider = Auth::createUserProvider(config()->string('auth.passwords.users.provider'));

        throw_if($user_provider === null, LogicException::class, 'The password broker user provider is not configured.');

        return new PasswordBroker($token_repository, $user_provider);
    }
}
