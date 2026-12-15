<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Lorisleiva\Actions\Concerns\AsAction;
use SensitiveParameter;

final class AcceptUserInvitation {
    use AsAction;

    /**
     * Enforces no Policy or Gate: the caller authorizes by validating the invitation token
     * (AcceptInvitation page), as no session user exists yet when the password is first set.
     */
    public function handle(User $user, #[SensitiveParameter] string $password): void {
        throw_if($user->password_changed_at !== null, LogicException::class, 'This user has already set their password.');

        $is_newly_verified = ! $user->hasVerifiedEmail();

        DB::transaction(function () use ($user, $password): void {
            $user->forceFill([
                'password' => $password,
                'password_changed_at' => now(),
                'email_verified_at' => $user->email_verified_at ?? now(),
                'remember_token' => Str::random(60),
            ])->save();

            activity()
                ->performedOn($user)
                ->event('password_changed')
                ->log('Password was set from the invitation link.');
        });

        if ($is_newly_verified) {
            event(new Verified($user));
        }
    }
}
