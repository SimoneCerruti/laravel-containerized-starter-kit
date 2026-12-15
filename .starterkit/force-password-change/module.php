<?php

declare(strict_types=1);

/*
 * Users created by an admin must choose their own password: `password_changed_at` stays null until
 * they do, and `EnsurePasswordIsChanged` redirects them to the profile page meanwhile.
 * The factory creates users with the password already changed; `withInitialPassword()` resets it.
 * `CreateUser` (`users:create`) stamps it, since the first administrator chooses their own password.
 * With MFA, changing the password also requires a valid MFA code, and a user with no MFA set up cannot change
 * it: they set MFA up first (the profile page lists it), so a stolen session cannot lock the owner out.
 */
return [
    'fragments' => [
        'database/migrations/0001_01_01_000000_create_users_table.php' => [
            'users-columns' => '$table->timestamp(\'password_changed_at\')->nullable();',
        ],
        'app/Models/User.php' => [
            'user-phpdoc' => '@property CarbonImmutable|null $password_changed_at',
            'user-casts' => '\'password_changed_at\' => \'immutable_datetime\',',
        ],
        'database/factories/UserFactory.php' => [
            'factory-definition' => '\'password_changed_at\' => now(),',
            'factory-states' => "public function withInitialPassword(): static {\n    return \$this->state(fn (array \$attributes): array => [\n        'password_changed_at' => null,\n    ]);\n}",
        ],
        'app/Actions/CreateUser.php' => [
            'create-user' => '$user->forceFill([\'password_changed_at\' => now()])->save();',
        ],
        'tests/ArchTest.php' => [
            'arch-strict-ignores' => "'App\\Filament\\Pages\\EditProfile',",
        ],
        'app/Providers/Filament/__KIT_PANEL_CLASS__PanelProvider.php' => [
            'panel-imports' => "use App\\Filament\\Pages\\EditProfile;\nuse App\\Http\\Middleware\\EnsurePasswordIsChanged;",
            'panel-auth-middleware' => 'EnsurePasswordIsChanged::class,',
            'panel-hooks' => '->profile(EditProfile::class)',
        ],
    ],
    'with' => [
        'filament-mfa' => [
            'fragments' => [
                'app/Filament/Pages/EditProfile.php' => [
                    'profile-imports' => "use Filament\\Auth\\MultiFactor\\Contracts\\MultiFactorAuthenticationProvider;\nuse Filament\\Auth\\MultiFactor\\MultiFactorChallenge;\nuse Illuminate\\Support\\Collection;",
                    'profile-form-components' => '...MultiFactorChallenge::make()->getFormComponents($this->getUser()),',
                    'profile-methods' => "public function save(): void {\n    parent::save();\n\n    \$this->data['currentPassword'] = null;\n\n    \$this->getMultiFactorChallengeStatePaths()\n        ->each(function (string \$state_path): void {\n            \$this->data[\$state_path] = null;\n        });\n}\n\n/** @return Collection<int, string> */\nprivate function getMultiFactorChallengeStatePaths(): Collection {\n    return collect(MultiFactorChallenge::make()->getEnabledProviders(\$this->getUser()))\n        ->map(fn (MultiFactorAuthenticationProvider \$provider): string => \$provider->getId())\n        ->values();\n}",
                    'profile-guard' => "if (MultiFactorChallenge::make()->getEnabledProviders(\$record) === []) {\n    throw ValidationException::withMessages(['data.currentPassword' => Lang::string('Set up multi-factor authentication before changing your password.')]);\n}\n",
                ],
                'tests/App/Filament/Pages/EditProfileTest.php' => [
                    'profile-test-prepare' => "test()->markTestSkipped('With MFA the password change also needs a valid code: see the MFA test below.');",
                    'profile-test-imports' => 'use Filament\\Auth\\MultiFactor\\App\\AppAuthentication;',
                    'profile-tests' => <<<'PHP'
it('changes the password with a valid MFA code', function (): void {
    $app_authentication = AppAuthentication::make();
    $user = User::factory()->withInitialPassword()->withoutMfa()->create([
        'app_authentication_secret' => $app_authentication->generateSecret(),
    ]);
    actingAs($user);

    expect($user->password_changed_at)->toBeNull();

    livewire(EditProfile::class)
        ->fillForm([
            'currentPassword' => 'password',
            'password' => 'Str0ng-Test-Passw0rd!',
            'passwordConfirmation' => 'Str0ng-Test-Passw0rd!',
            'app' => ['code' => $app_authentication->getCurrentCode($user)],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('Str0ng-Test-Passw0rd!', $user->refresh()->password))->toBeTrue()
        ->and($user->password_changed_at)->not->toBeNull();
});

it('refuses a password change with a wrong MFA code', function (): void {
    $user = User::factory()->withInitialPassword()->withoutMfa()->create([
        'app_authentication_secret' => AppAuthentication::make()->generateSecret(),
    ]);
    actingAs($user);

    livewire(EditProfile::class)
        ->fillForm([
            'currentPassword' => 'password',
            'password' => 'Str0ng-Test-Passw0rd!',
            'passwordConfirmation' => 'Str0ng-Test-Passw0rd!',
            'app' => ['code' => '000000'],
        ])
        ->call('save')
        ->assertHasFormErrors();

    expect(Hash::check('Str0ng-Test-Passw0rd!', $user->refresh()->password))->toBeFalse()
        ->and($user->password_changed_at)->toBeNull();
});

it('refuses a password change from a user who has not set up MFA', function (): void {
    $user = User::factory()->withInitialPassword()->withoutMfa()->create();
    actingAs($user);

    livewire(EditProfile::class)
        ->fillForm([
            'currentPassword' => 'password',
            'password' => 'Str0ng-Test-Passw0rd!',
            'passwordConfirmation' => 'Str0ng-Test-Passw0rd!',
        ])
        ->call('save')
        ->assertHasFormErrors(['currentPassword']);

    expect(Hash::check('Str0ng-Test-Passw0rd!', $user->refresh()->password))->toBeFalse()
        ->and($user->password_changed_at)->toBeNull();
});
PHP,
                ],
            ],
        ],
    ],
];
