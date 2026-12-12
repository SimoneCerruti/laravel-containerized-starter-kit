<?php

declare(strict_types=1);

return [
    // How long the link mailed to a new user stays valid. After that an administrator must send a new invitation.
    'validity_hours' => (int) env('USER_INVITATION_VALIDITY_HOURS', 24),
];
