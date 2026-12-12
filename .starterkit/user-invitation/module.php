<?php

declare(strict_types=1);

/*
 * Users are invited, not given a password: `users:invite` (and `InviteUser`, for an admin screen of your own)
 * creates the user with a random password nobody sees and mails a signed, single-use link to
 * `AcceptInvitation`, where the user chooses their own password and verifies their email. The link is valid
 * for USER_INVITATION_VALIDITY_HOURS. A user who has not set a password yet cannot log in, so a resent
 * invitation (`SendUserInvitation`) is the only way in; the signed link carries the user id, not the email.
 * Needs `force-password-change` (`password_changed_at` tells an invited user from a registered one).
 * With the MFA module the user is then sent to the MFA set-up page on the first login.
 */
return [
    'env' => [
        'USER_INVITATION_VALIDITY_HOURS' => '24',
    ],
    'fragments' => [
        'database/factories/UserFactory.php' => [
            'factory-states' => "/**\n * A user just created by an administrator, who has not opened the invitation link yet:\n * email unverified and no password of their own.\n */\npublic function invited(): static {\n    return \$this->unverified()->withInitialPassword();\n}",
        ],
        'app/Providers/Filament/__KIT_PANEL_CLASS__PanelProvider.php' => [
            'panel-imports' => "use App\\Actions\\SendUserInvitation;\nuse App\\Filament\\Auth\\AcceptInvitation;\nuse Illuminate\\Support\\Facades\\Route;",
            'panel-hooks' => "->routes(fn () => Route::get('invitation', AcceptInvitation::class)\n    ->middleware('signed')\n    ->name(SendUserInvitation::ROUTE_NAME))",
        ],
    ],
];
