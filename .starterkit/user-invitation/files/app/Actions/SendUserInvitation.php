<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use App\Notifications\UserInvitationNotification;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use LogicException;
use Lorisleiva\Actions\Concerns\AsAction;

final class SendUserInvitation {
    use AsAction;

    public const string ROUTE_NAME = 'auth.invitation.accept';

    /**
     * Sends a fresh single-use link to the page where the user sets their own password, and
     * invalidates any link sent before. The link carries the user id, not the email, so no
     * address lands in access logs or browser history.
     */
    public function handle(User $user): void {
        throw_if($user->password_changed_at !== null, LogicException::class, 'This user has already set their password.');

        $validity_hours = config()->integer('user-invitation.validity_hours');

        $url = DB::transaction(function () use ($user, $validity_hours): string {
            $token = GetUserInvitationPasswordBroker::run()->createToken($user);

            activity()
                ->performedOn($user)
                ->event('user_invited')
                ->log('Invitation was sent.');

            return URL::temporarySignedRoute(
                Filament::getDefaultPanel()->generateRouteName(self::ROUTE_NAME),
                now()->addHours($validity_hours),
                ['user' => $user->id, 'token' => $token],
            );
        });

        $user->notify(new UserInvitationNotification($url, $validity_hours));
    }
}
