<?php

declare(strict_types=1);

/*
 * Filament Shield on top of the `permission` module (the installer always activates both).
 * `config/filament-shield.php` is published by the package and then changed entry by entry: the user and
 * role models of the app, the super admin role granted through a gate, and no role policy registered.
 * Run `php artisan shield:generate --all` once the resources exist to create their permissions.
 */
return [
    'require' => [
        'bezhansalleh/filament-shield' => '^4.3',
    ],
    'artisan' => [
        'php artisan vendor:publish --tag=filament-shield-config --no-interaction',
    ],
    'config' => [
        'config/filament-shield.php' => [
            'strict_types' => true,
            'use' => ['App\\Enums\\Role', 'App\\Models\\User'],
            'set' => [
                'auth_provider_model' => 'User::class',
                'super_admin.name' => 'Role::SUPER_ADMIN->value',
                'super_admin.define_via_gate' => 'true',
                'super_admin.enabled' => 'false',
                'register_role_policy' => 'false',
            ],
        ],
    ],
    'fragments' => [
        'app/Providers/Filament/__KIT_PANEL_CLASS__PanelProvider.php' => [
            'panel-imports' => 'use BezhanSalleh\FilamentShield\FilamentShieldPlugin;',
            'panel-plugins' => 'FilamentShieldPlugin::make(),',
        ],
    ],
];
