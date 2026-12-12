<?php

declare(strict_types=1);

use App\Actions\InviteUser;
use App\Models\User;
use App\Notifications\UserInvitationNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

mutates(InviteUser::class);

it('creates a user without a password of their own and mails the invitation', function (): void {
    Notification::fake();

    $user = InviteUser::run('Ada', 'Lovelace', 'ada@example.com');

    expect($user->password_changed_at)->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and(Hash::check('password', $user->password))->toBeFalse();

    Notification::assertSentTo($user, UserInvitationNotification::class);
});
