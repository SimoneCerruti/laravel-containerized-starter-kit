## User invitations

- Invite a user with `php artisan users:invite`: they get an email with a link (valid `USER_INVITATION_VALIDITY_HOURS`, 24 by default, single use) where they choose their own password and verify their email.
- Make sure the mail transport of each environment works, or the invitation never arrives. The link is built from `APP_URL`.
- To resend an invitation call `App\Actions\SendUserInvitation::run($user)`: it invalidates the previous link.
