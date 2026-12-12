<?php

declare(strict_types=1);

/*
 * Database and file backups with a daily run, cleanup and health monitoring. `config/backup.php` is
 * published by the package and then changed entry by entry (see `config`): the disks come from
 * BACKUP_DISKS (comma separated), the mail channel is on only when BACKUP_NOTIFICATION_EMAIL is set, and
 * BACKUP_ENABLED is the master switch read by the scheduler. The `google-drive` variant adds a Google Drive
 * disk, registered in AppServiceProvider, next to the local one.
 */
return [
    'require' => [
        'spatie/laravel-backup' => '^10.3',
    ],
    'artisan' => [
        'php artisan vendor:publish --tag=backup-config --no-interaction',
    ],
    'config' => [
        'config/backup.php' => [
            'strict_types' => true,
            'set' => [
                'backup.destination.disks' => "array_filter(explode(',', (string) env('BACKUP_DISKS', 'local')))",
                'monitor_backups.0.disks' => "array_filter(explode(',', (string) env('BACKUP_DISKS', 'local')))",
            'notifications.notifications.BackupHasFailedNotification::class' => "filled(env('BACKUP_NOTIFICATION_EMAIL')) ? ['mail'] : []",
            'notifications.notifications.UnhealthyBackupWasFoundNotification::class' => "filled(env('BACKUP_NOTIFICATION_EMAIL')) ? ['mail'] : []",
            'notifications.notifications.CleanupHasFailedNotification::class' => "filled(env('BACKUP_NOTIFICATION_EMAIL')) ? ['mail'] : []",
            'notifications.notifications.BackupWasSuccessfulNotification::class' => "filled(env('BACKUP_NOTIFICATION_EMAIL')) ? ['mail'] : []",
            'notifications.notifications.HealthyBackupWasFoundNotification::class' => "filled(env('BACKUP_NOTIFICATION_EMAIL')) ? ['mail'] : []",
            'notifications.notifications.CleanupWasSuccessfulNotification::class' => "filled(env('BACKUP_NOTIFICATION_EMAIL')) ? ['mail'] : []",
                // spatie validates the address even with no channel enabled, so an empty value needs a valid fallback.
                'notifications.mail.to' => "env('BACKUP_NOTIFICATION_EMAIL') ?: 'hello@example.com'",
            ],
            'add' => [
                // Master switch read by the scheduler: BACKUP_ENABLED=false (for example in staging) skips backup:run, backup:clean and backup:monitor.
                'enabled' => "(bool) env('BACKUP_ENABLED', true)",
            ],
        ],
    ],
    'env' => [
        'BACKUP_ENABLED' => 'true',
        'BACKUP_DISKS' => 'local',
        'BACKUP_ARCHIVE_PASSWORD' => '',
        'BACKUP_NOTIFICATION_EMAIL' => '',
    ],
    'fragments' => [
        'routes/console.php' => [
            'schedule' => "Schedule::command('backup:clean')->when(fn (): bool => config('backup.enabled'))->dailyAt('01:00');\nSchedule::command('backup:run')->when(fn (): bool => config('backup.enabled'))->dailyAt('01:30');\nSchedule::command('backup:monitor')->when(fn (): bool => config('backup.enabled'))->dailyAt('03:00');",
        ],
    ],
    'variants' => [
        'google-drive' => [
            'require' => [
                'masbug/flysystem-google-drive-ext' => '^2.4',
            ],
            'env' => [
                'BACKUP_DISKS' => 'local,google',
                'GOOGLE_DRIVE_CLIENT_ID' => '',
                'GOOGLE_DRIVE_CLIENT_SECRET' => '',
                'GOOGLE_DRIVE_REFRESH_TOKEN' => '',
                'GOOGLE_DRIVE_FOLDER' => 'Backups/__KIT_APP_SLUG__',
            ],
            'fragments' => [
                'config/filesystems.php' => [
                    'filesystem-disks' => 'fragments/google-disk.php',
                ],
                'app/Providers/AppServiceProvider.php' => [
                    'app-imports' => 'fragments/google-drive-imports.php',
                    'app-boot' => 'fragments/google-drive-boot.php',
                ],
            ],
            'json' => [
                'composer' => [
                    'extra.google/apiclient-services' => ['Drive'],
                    'scripts.pre-autoload-dump' => ['Google\\Task\\Composer::cleanup'],
                ],
            ],
        ],
    ],
];
