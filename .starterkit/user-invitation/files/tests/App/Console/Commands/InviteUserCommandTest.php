<?php

declare(strict_types=1);

use App\Models\User;
use App\Notifications\UserInvitationNotification;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\artisan;

it('invites a user from the answers', function (): void {
    Notification::fake();

    artisan('users:invite')
        ->expectsQuestion('First name', 'Ada')
        ->expectsQuestion('Last name', 'Lovelace')
        ->expectsQuestion('Email', 'ada@example.com')
        ->expectsOutputToContain('Invitation sent to ada@example.com.')
        ->assertSuccessful();

    Notification::assertSentTo(User::query()->where('email', 'ada@example.com')->firstOrFail(), UserInvitationNotification::class);
});

it('takes the name and the email from the options', function (): void {
    Notification::fake();

    artisan('users:invite', ['--first-name' => 'Ada', '--last-name' => 'Lovelace', '--email' => 'ada@example.com'])->assertSuccessful();

    expect(User::query()->where('email', 'ada@example.com')->exists())->toBeTrue();
});

it('fails when a user with the same email already exists', function (): void {
    Notification::fake();
    User::factory()->create(['email' => 'ada@example.com']);

    artisan('users:invite', ['--first-name' => 'Ada', '--last-name' => 'Lovelace', '--email' => 'ADA@example.com'])
        ->expectsOutputToContain('already exists')
        ->assertFailed();

    Notification::assertNothingSent();
});
