<?php

declare(strict_types=1);

/*
 * UI language per user. The `Locale` enum is generated from the languages picked at install time,
 * and `ApplyUserLocale` sets the app locale from `User::$locale` on every authenticated request.
 * With Filament the middleware joins the panel's auth middleware, otherwise the web group.
 * `php artisan translation:audit` (simonecerruti/laravel-translation-audit) reports the missing translations,
 * detecting the supported locales from the files in `lang/`. Its config and GitHub workflow are published by the
 * package at install time instead of being copied here, so they always are the ones of the installed version. The
 * only change to the workflow is its PHP version: the package defaults to an older one, the app requires this one.
 * The translation keys are English phrases, so `lang/en.json` stays empty: the audit leaves `en` out of the missing
 * translations (`ignore_locales`), or it would report every key.
 */
return [
    'artisan' => [
        'php artisan vendor:publish --tag=laravel-translation-audit-config --tag=laravel-translation-audit-github-workflow --no-interaction',
        "sed -i -E \"s/(php-version: )'[0-9.]+'/\\1'8.5'/\" .github/workflows/audit-translations.yml",
    ],
    'config' => [
        'config/translation-audit.php' => [
            'set' => [
                'ignore_locales' => "['en' => 'missing']",
            ],
        ],
    ],
    'require-dev' => [
        'laravel-lang/common' => '^6.7',
        'simonecerruti/laravel-translation-audit' => '^0.14.0',
    ],
    'fragments' => [
        'database/migrations/0001_01_01_000000_create_users_table.php' => [
            'users-columns' => '$table->string(\'locale\')->default(config(\'app.locale\'));',
        ],
        'app/Models/User.php' => [
            'user-imports' => "use App\\Enums\\Locale;\nuse Illuminate\\Contracts\\Translation\\HasLocalePreference;",
            'user-phpdoc' => '@property Locale $locale',
            'user-implements' => 'HasLocalePreference,',
            'user-casts' => '\'locale\' => Locale::class,',
            'user-attribute-defaults' => "'locale' => Locale::__KIT_DEFAULT_LOCALE_CASE__->value,",
            'user-methods' => "public function preferredLocale(): string {\n    return \$this->locale->value;\n}",
        ],
        'database/factories/UserFactory.php' => [
            'factory-definition' => '\'locale\' => config(\'app.locale\'),',
        ],
    ],
];
