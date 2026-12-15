<?php

declare(strict_types=1);

/*
 * Spatie media library with a path generator that groups files by owner model. The Filament
 * plugin is added only with the panel. `config/media-library.php` and the media migration are published
 * by the package and then changed entry by entry: the default disk is `local` and the path generator
 * is the app's one. The migration keeps the package's file with UUID morph columns instead of integer ones,
 * and gets a fixed name so that it runs in the same place on every install.
 */
return [
    'require' => [
        'spatie/laravel-medialibrary' => '^11.0',
    ],
    'artisan' => [
        'php artisan vendor:publish --tag=medialibrary-config --tag=medialibrary-migrations --no-interaction',
        'mv database/migrations/*_create_media_table.php database/migrations/0001_01_01_000030_create_media_table.php',
        'grep -q "morphs(\'model\')" database/migrations/0001_01_01_000030_create_media_table.php',
        'sed -i "s/morphs(\'model\')/uuidMorphs(\'model\')/" database/migrations/0001_01_01_000030_create_media_table.php',
    ],
    'config' => [
        'config/media-library.php' => [
            'strict_types' => true,
            'use' => ['App\\Support\\MediaPathGenerator'],
            'set' => [
                'disk_name' => "env('MEDIA_DISK', 'local')",
                'path_generator' => 'MediaPathGenerator::class',
            ],
        ],
    ],
    'env' => [
        'MEDIA_DISK' => 'local',
    ],
    'fragments' => [
        'tests/ArchTest.php' => [
            'arch-strict-ignores' => "'App\\Support\\MediaPathGenerator',",
            'arch-vendor-migrations' => "'create_media_table',",
        ],
    ],
    'variants' => [
        'filament' => [
            'require' => ['filament/spatie-laravel-media-library-plugin' => '^5.0'],
        ],
    ],
];
