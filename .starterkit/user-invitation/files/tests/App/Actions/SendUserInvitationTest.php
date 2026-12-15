<?php

declare(strict_types=1);

use App\Actions\GetUserInvitationPasswordBroker;
use App\Actions\SendUserInvitation;
use App\Models\User;
use App\Notifications\UserInvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Uri;
use Spatie\Activitylog\Models\Activity;

use function Pest\Laravel\freezeTime;
use function Pest\Laravel\travel;

mutates(SendUserInvitation::class, GetUserInvitationPasswordBroker::class, UserInvitationNotification::class);

function sendUserInvitationAndGetUrl(User $user): string {
    Notification::fake();

    SendUserInvitation::run($user);

    /** @var UserInvitationNotification $notification */
    $notification = Notification::sent($user, UserInvitationNotification::class)->last();

    return $notification->url;
}

describe('SendUserInvitation', function (): void {
    it('mails a signed link to the invitation page, carrying the user id but not the email', function (): void {
        $user = User::factory()->invited()->create();

        $url = Uri::of(sendUserInvitationAndGetUrl($user));

        expect($url->path())->toEndWith('/invitation')
            ->and($url->query()->get('user'))->toBe($user->id)
            ->and($url->query()->get('token'))->toBeString()->not->toBeEmpty()
            ->and($url->query()->get('signature'))->toBeString()->not->toBeEmpty()
            ->and($url->query()->get('expires'))->not->toBeNull()
            ->and((string) $url)->not->toContain(urlencode($user->email));
    });

    it('signs the link for the configured validity', function (): void {
        freezeTime();
        config()->set('user-invitation.validity_hours', 5);
        $user = User::factory()->invited()->create();

        $expires = (int) Uri::of(sendUserInvitationAndGetUrl($user))->query()->get('expires');

        expect($expires)->toBe(now()->addHours(5)->getTimestamp());
    });

    it('stores only a hash of the token', function (): void {
        $user = User::factory()->invited()->create();

        $token = (string) Uri::of(sendUserInvitationAndGetUrl($user))->query()->get('token');

        expect(DB::table('password_reset_tokens')->where('email', $user->email)->value('token'))->toBeString()->not->toBe($token);
    });

    it('keeps a single valid token per user when the invitation is resent', function (): void {
        $user = User::factory()->invited()->create();

        $first_token = (string) Uri::of(sendUserInvitationAndGetUrl($user))->query()->get('token');
        $second_token = (string) Uri::of(sendUserInvitationAndGetUrl($user))->query()->get('token');

        $broker = GetUserInvitationPasswordBroker::run();

        expect(DB::table('password_reset_tokens')->where('email', $user->email)->count())->toBe(1)
            ->and($broker->tokenExists($user, $first_token))->toBeFalse()
            ->and($broker->tokenExists($user, $second_token))->toBeTrue();
    });

    it('expires the token after the configured validity', function (): void {
        config()->set('user-invitation.validity_hours', 2);
        $user = User::factory()->invited()->create();

        $token = (string) Uri::of(sendUserInvitationAndGetUrl($user))->query()->get('token');

        travel(119)->minutes();
        expect(GetUserInvitationPasswordBroker::run()->tokenExists($user, $token))->toBeTrue();

        travel(2)->minutes();
        expect(GetUserInvitationPasswordBroker::run()->tokenExists($user, $token))->toBeFalse();
    });

    it('logs the invitation in the activity log', function (): void {
        $user = User::factory()->invited()->create();

        sendUserInvitationAndGetUrl($user);

        $activity = Activity::query()->where('event', 'user_invited')->sole();

        expect($activity->subject_id)->toBe($user->id)
            ->and($activity->description)->toBe('Invitation was sent.');
    });

    it('mails the link with the validity in hours', function (): void {
        config()->set('user-invitation.validity_hours', 24);
        $user = User::factory()->invited()->create();

        $url = sendUserInvitationAndGetUrl($user);

        Notification::assertSentTo($user, UserInvitationNotification::class, function (UserInvitationNotification $notification) use ($user, $url): bool {
            $mail = $notification->toMail($user);

            expect($mail->actionUrl)->toBe($url)
                ->and($notification->via($user))->toBe(['mail'])
                ->and(collect($mail->outroLines)->implode(' '))->toContain('24');

            return true;
        });
    });

    it('refuses to invite a user who has already set their password', function (): void {
        Notification::fake();
        $user = User::factory()->create();

        expect(fn () => SendUserInvitation::run($user))
            ->toThrow(LogicException::class, 'This user has already set their password.');

        Notification::assertNothingSent();
    });
});
