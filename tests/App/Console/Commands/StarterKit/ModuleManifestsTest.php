<?php

declare(strict_types=1);

use App\Console\Commands\StarterKit\ModuleManifest;
use Symfony\Component\Finder\Finder;

use function Safe\file_get_contents;

/**
 * @return list<string>
 */
function shippedModulePaths(): array {
    return collect(Finder::create()->directories()->depth(0)->in(dirname(__DIR__, 5).'/.starterkit'))
        ->map(fn (SplFileInfo $directory): string => $directory->getPathname())
        ->values()
        ->all();
}

/**
 * @return list<string>
 */
function allVariantsOf(string $module_path): array {
    if (! is_file("{$module_path}/module.php")) {
        return [];
    }

    $manifest = require "{$module_path}/module.php";

    return array_map(strval(...), array_keys($manifest['variants'] ?? []));
}

/**
 * @return list<string> the modules a manifest extends through its `with` entries
 */
function companionModulesOf(string $module_path): array {
    if (! is_file("{$module_path}/module.php")) {
        return [];
    }

    $manifest = require "{$module_path}/module.php";

    return array_map(strval(...), array_keys($manifest['with'] ?? []));
}

/**
 * Everything a marker can live in: the project file, module stubs for the same path and every fragment.
 */
function markerSources(string $target): string {
    $sources = [];

    if (is_file(dirname(__DIR__, 5).'/'.$target)) {
        $sources[] = file_get_contents(dirname(__DIR__, 5).'/'.$target);
    }

    foreach (shippedModulePaths() as $module_path) {
        if (is_file("{$module_path}/files/{$target}")) {
            $sources[] = file_get_contents("{$module_path}/files/{$target}");
        }

        foreach (Finder::create()->files()->in($module_path)->name('*.php') as $file) {
            $sources[] = file_get_contents($file->getPathname());
        }
    }

    return implode("\n", $sources);
}

it('loads every shipped manifest with all of its variants', function (string $module_path): void {
    $manifest = ModuleManifest::load($module_path, allVariantsOf($module_path), companionModulesOf($module_path));

    expect($manifest->name)->toBe(basename($module_path));
})->with(fn (): array => shippedModulePaths());

it('only injects fragments into markers that exist', function (string $module_path): void {
    $manifest = ModuleManifest::load($module_path, allVariantsOf($module_path), companionModulesOf($module_path));

    expect($manifest->name)->toBe(basename($module_path));

    foreach ($manifest->fragments as $target => $markers) {
        foreach (array_keys($markers) as $marker) {
            expect(markerSources((string) $target))->toContain("@kit:{$marker}");
        }
    }
})->with(fn (): array => shippedModulePaths());

it('only rewrites text that exists in the file it targets', function (string $module_path): void {
    $manifest = ModuleManifest::load($module_path, allVariantsOf($module_path), companionModulesOf($module_path));

    expect($manifest->name)->toBe(basename($module_path));

    foreach ($manifest->replace as $target => $replacements) {
        $contents = collect([dirname(__DIR__, 5).'/'.$target, ...array_map(fn (string $path): string => "{$path}/files/{$target}", shippedModulePaths())])
            ->filter(fn (string $path): bool => is_file($path))
            ->map(fn (string $path): string => file_get_contents($path))
            ->implode("\n");

        expect($contents)->not->toBe('', "{$target} is not shipped by the kit");

        foreach (array_keys($replacements) as $search) {
            expect($contents)->toContain($search);
        }
    }
})->with(fn (): array => shippedModulePaths());

test('the mattpocock skills module pins the skills CLI, never installs for every agent and ships no setup files', function (): void {
    $manifest = ModuleManifest::load(base_path('.starterkit/mattpocock-skills'));

    expect($manifest->artisan)->toBe(['npx --yes skills@1.9.1 add mattpocock/skills -a codex -a claude-code -y'])
        ->and(base_path('.starterkit/mattpocock-skills/files'))->not->toBeDirectory()
        ->and(file_get_contents(base_path('.starterkit/mattpocock-skills/SETUP.md')))->toContain('/setup-matt-pocock-skills', 'built-in `/code-review`', 'skills@1.9.1 remove code-review');
});

test('the ponytail module declares the pinned Claude Code plugin and installs the skills for Codex only', function (): void {
    $manifest = ModuleManifest::load(base_path('.starterkit/ponytail'));

    expect($manifest->artisan)->toBe(['npx --yes skills@1.9.1 add DietrichGebert/ponytail -a codex -y'])
        ->and($manifest->json_files['.claude/settings.json'])->toBe([
            'extraKnownMarketplaces.ponytail' => ['source' => ['source' => 'github', 'repo' => 'DietrichGebert/ponytail', 'ref' => 'v5.4.0']],
            'enabledPlugins.ponytail@ponytail' => true,
        ]);
});

test('the multilingual module publishes the translation audit files from the package instead of shipping copies', function (): void {
    $manifest = ModuleManifest::load(base_path('.starterkit/multilingual'));

    expect($manifest->artisan[0])->toContain('laravel-translation-audit-config', 'laravel-translation-audit-github-workflow')
        ->and(base_path('.starterkit/multilingual/files/config/translation-audit.php'))->not->toBeFile()
        ->and($manifest->config['config/translation-audit.php']['set'])->toBe(['ignore_locales' => "['en' => 'missing']"])
        ->and(base_path('.starterkit/multilingual/files/.github'))->not->toBeDirectory();
});

test('the force-password-change module tests the password change with a valid and a wrong MFA code only when filament-mfa is active', function (): void {
    $path = base_path('.starterkit/force-password-change');
    $target = 'tests/App/Filament/Pages/EditProfileTest.php';

    $with_mfa = ModuleManifest::load($path, [], ['filament-mfa'])->fragments[$target];
    $without_mfa = ModuleManifest::load($path)->fragments[$target] ?? [];

    expect($with_mfa['profile-test-imports'])->toBe('use Filament\Auth\MultiFactor\App\AppAuthentication;')
        ->and($with_mfa['profile-tests'])->toContain("it('changes the password with a valid MFA code'", "it('refuses a password change with a wrong MFA code'", "it('refuses a password change from a user who has not set up MFA'")
        ->and($without_mfa)->toBe([]);
});
