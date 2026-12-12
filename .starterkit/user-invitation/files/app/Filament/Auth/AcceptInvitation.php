<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use App\Actions\AcceptUserInvitation;
use App\Actions\GetUserInvitationPasswordBroker;
use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\PasswordResetResponse;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use SensitiveParameter;

final class AcceptInvitation extends ResetPassword {
    #[Unexposed]
    public function mount(?string $email = null, #[SensitiveParameter] ?string $token = null): void {
        $user_id = request()->string('user')->toString();

        $user = Str::isUuid($user_id) ? User::query()->whereKey($user_id)->first() : null;

        parent::mount($user->email ?? '', $token);
    }

    #[Exposed]
    public function resetPassword(): ?PasswordResetResponse {
        try {
            $this->rateLimit(2);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        if ($this->isResetPasswordRateLimited($this->email)) {
            return null;
        }

        /** @var array{password: string} $data */
        $data = $this->form->getState();

        $is_accepted = false;

        $status = GetUserInvitationPasswordBroker::run()->reset(
            [
                'email' => (string) $this->email,
                'token' => (string) $this->token,
                'password' => $data['password'],
            ],
            function (User $user, #[SensitiveParameter] string $password) use (&$is_accepted): void {
                if ($user->password_changed_at !== null || ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
                    return;
                }

                AcceptUserInvitation::run($user, $password);

                $is_accepted = true;
            },
        );

        if ($status === Password::PASSWORD_RESET && $is_accepted) {
            Notification::make()
                ->title(Lang::string('Your password has been set. You can now log in.'))
                ->success()
                ->send();

            return resolve(PasswordResetResponse::class);
        }

        Notification::make()
            ->title(Lang::string('This invitation link is invalid or has expired. Ask an administrator to send a new one.'))
            ->danger()
            ->send();

        return null;
    }

    #[Unexposed]
    public function getTitle(): string {
        return Lang::string('Set your password');
    }

    #[Unexposed]
    public function getHeading(): string {
        return Lang::string('Set your password');
    }

    #[Unexposed]
    public function getResetPasswordFormAction(): Action {
        return parent::getResetPasswordFormAction()
            ->label(Lang::string('Set password'));
    }
}
