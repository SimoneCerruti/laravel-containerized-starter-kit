<?php

declare(strict_types=1);

use App\Actions\AcceptUserInvitation;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

mutates(AcceptUserInvitation::class);

describe('AcceptUserInvitation', function (): void {
    it('sets the password, records the change and verifies the email', function (): void {
        Event::fake([Verified::class]);
        $user = User::factory()->invited()->create();
        $previous_remember_token = $user->remember_token;

        expect($user->password_changed_at)->toBeNull()
            ->and($user->hasVerifiedEmail())->toBeFalse();

        AcceptUserInvitation::run($user, 'Str0ng-Test-Passw0rd!');

        $user->refresh();

        expect(Hash::check('Str0ng-Test-Passw0rd!', $user->password))->toBeTrue()
            ->and($user->password_changed_at)->not->toBeNull()
            ->and($user->hasVerifiedEmail())->toBeTrue()
            ->and($user->remember_token)->not->toBe($previous_remember_token)
            ->and(Activity::query()->where('event', 'password_changed')->sole()->subject_id)->toBe($user->id);

        Event::assertDispatched(Verified::class, fn (Verified $event): bool => $event->user instanceof User && $event->user->is($user));
    });

    it('keeps an existing verification date and fires no verification event', function (): void {
        Event::fake([Verified::class]);
        $user = User::factory()->withInitialPassword()->create();
        $verified_at = $user->email_verified_at;

        AcceptUserInvitation::run($user, 'Str0ng-Test-Passw0rd!');

        expect($user->refresh()->email_verified_at?->getTimestamp())->toBe($verified_at?->getTimestamp());

        Event::assertNotDispatched(Verified::class);
    });

    it('refuses a user who has already set their password', function (): void {
        $user = User::factory()->create();

        expect(fn () => AcceptUserInvitation::run($user, 'Str0ng-Test-Passw0rd!'))
            ->toThrow(LogicException::class, 'This user has already set their password.')
            ->and(Hash::check('Str0ng-Test-Passw0rd!', $user->refresh()->password))->toBeFalse();
    });
});
