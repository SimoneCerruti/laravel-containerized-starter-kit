<?php

declare(strict_types=1);

use App\Filament\Auth\AcceptInvitation;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Uri;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;

mutates(AcceptInvitation::class);

/** @return Testable<Component> */
function openInvitationPage(string $url): Testable {
    /** @var array<string, string> $query */
    $query = Uri::of($url)->query()->all();

    return Livewire::withQueryParams($query)->test(AcceptInvitation::class);
}

/** @return Testable<Component> */
function submitInvitationPassword(string $url, string $password = 'Str0ng-Test-Passw0rd!'): Testable {
    return openInvitationPage($url)
        ->fillForm([
            'password' => $password,
            'passwordConfirmation' => $password,
        ])
        ->call('resetPassword');
}

function expectPasswordNotSetFromInvitation(User $user): void {
    $user->refresh();

    expect($user->password_changed_at)->toBeNull()
        ->and(Hash::check('Str0ng-Test-Passw0rd!', $user->password))->toBeFalse();
}

describe('AcceptInvitation', function (): void {
    it('opens the set-password page from the signed link', function (): void {
        $user = User::factory()->invited()->create();

        get(sendUserInvitationAndGetUrl($user))
            ->assertOk()
            ->assertSee('Set your password');
    });

    it('rejects a link with a tampered signature', function (): void {
        $user = User::factory()->invited()->create();
        $other_user = User::factory()->invited()->create();

        get(str_replace($user->id, $other_user->id, sendUserInvitationAndGetUrl($user)))->assertForbidden();
    });

    it('rejects the link once its signature has expired', function (): void {
        config()->set('user-invitation.validity_hours', 1);
        $url = sendUserInvitationAndGetUrl(User::factory()->invited()->create());

        travel(61)->minutes();

        get($url)->assertForbidden();
    });

    it('pre-fills the email of the invited user', function (): void {
        $user = User::factory()->invited()->create();

        openInvitationPage(sendUserInvitationAndGetUrl($user))
            ->assertFormSet(['email' => $user->email]);
    });

    it('sets the password, verifies the email and sends the user to the login page', function (): void {
        $user = User::factory()->invited()->create();

        expect($user->hasVerifiedEmail())->toBeFalse();

        submitInvitationPassword(sendUserInvitationAndGetUrl($user))
            ->assertHasNoFormErrors()
            ->assertNotified('Your password has been set. You can now log in.')
            ->assertRedirect(Filament::getLoginUrl());

        $user->refresh();

        expect(Hash::check('Str0ng-Test-Passw0rd!', $user->password))->toBeTrue()
            ->and($user->password_changed_at)->not->toBeNull()
            ->and($user->hasVerifiedEmail())->toBeTrue();
    });

    it('refuses the token once the configured validity has passed', function (): void {
        config()->set('user-invitation.validity_hours', 1);
        $user = User::factory()->invited()->create();
        $url = sendUserInvitationAndGetUrl($user);

        travel(61)->minutes();

        submitInvitationPassword($url)
            ->assertNotified('This invitation link is invalid or has expired. Ask an administrator to send a new one.')
            ->assertNoRedirect();

        expectPasswordNotSetFromInvitation($user);
    });

    it('works only once', function (): void {
        $user = User::factory()->invited()->create();
        $url = sendUserInvitationAndGetUrl($user);

        submitInvitationPassword($url)->assertRedirect(Filament::getLoginUrl());

        travel(2)->minutes();

        submitInvitationPassword($url, 'An0ther-Str0ng-Passw0rd!')
            ->assertNotified('This invitation link is invalid or has expired. Ask an administrator to send a new one.')
            ->assertNoRedirect();

        expect(Hash::check('Str0ng-Test-Passw0rd!', $user->refresh()->password))->toBeTrue();
    });

    it('refuses a link superseded by a resent invitation', function (): void {
        $user = User::factory()->invited()->create();

        $first_url = sendUserInvitationAndGetUrl($user);
        sendUserInvitationAndGetUrl($user);

        submitInvitationPassword($first_url)
            ->assertNotified('This invitation link is invalid or has expired. Ask an administrator to send a new one.');

        expectPasswordNotSetFromInvitation($user);
    });

    it('refuses an unknown or malformed user id', function (string $user_id): void {
        $user = User::factory()->invited()->create();
        $url = sendUserInvitationAndGetUrl($user);

        submitInvitationPassword(str_replace($user->id, $user_id, $url))
            ->assertFormSet(['email' => ''])
            ->assertNotified('This invitation link is invalid or has expired. Ask an administrator to send a new one.');

        expectPasswordNotSetFromInvitation($user);
    })->with([
        'unknown uuid' => '00000000-0000-4000-8000-000000000000',
        'not a uuid' => 'not-a-uuid',
    ]);

    it('rejects a password that does not meet the strength requirements', function (string $password): void {
        $user = User::factory()->invited()->create();

        submitInvitationPassword(sendUserInvitationAndGetUrl($user), $password)
            ->assertHasFormErrors(['password' => Password::class]);

        expect($user->refresh()->password_changed_at)->toBeNull();
    })->with([
        'shorter than 12 characters' => 'Sh0rt-Pass!',
        'without a symbol' => 'Str0ngTestPassw0rd',
        'without an uppercase letter' => 'str0ng-test-passw0rd!',
    ]);

    it('requires the password and its confirmation to match', function (): void {
        $user = User::factory()->invited()->create();

        openInvitationPage(sendUserInvitationAndGetUrl($user))
            ->fillForm([
                'password' => 'Str0ng-Test-Passw0rd!',
                'passwordConfirmation' => 'Different-Passw0rd!',
            ])
            ->call('resetPassword')
            ->assertHasFormErrors(['password' => 'same']);

        expectPasswordNotSetFromInvitation($user);
    });

    it('sends an already authenticated user to the panel', function (): void {
        $url = sendUserInvitationAndGetUrl(User::factory()->invited()->create());

        actingAs(User::factory()->create());

        openInvitationPage($url)->assertRedirect(Filament::getUrl());
    });
});
