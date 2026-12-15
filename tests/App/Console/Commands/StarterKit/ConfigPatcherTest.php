<?php

declare(strict_types=1);

use App\Console\Commands\StarterKit\ConfigPatcher;

use function Safe\preg_match_all;

function configFixture(): string {
    return <<<'PHP'
<?php

use Vendor\Package\Thing;

return [
    // the master switch
    'enabled' => true,

    'destination' => [
        'disks' => [
            'local',
        ],
        'notify' => [
            Thing::class => ['mail'],
        ],
    ],

    'monitor' => [
        [
            'name' => 'app',
            'disks' => ['local'],
        ],
    ],
];

PHP;
}

describe('set', function (): void {
    test('replaces one value and leaves comments and the rest as they are', function (): void {
        $patched = (new ConfigPatcher)->set(configFixture(), 'enabled', "(bool) env('ENABLED', true)");

        expect($patched)->toContain("// the master switch\n    'enabled' => (bool) env('ENABLED', true),")
            ->and($patched)->toContain("'disks' => [\n            'local',\n        ],");
    });

    test('reaches nested keys, class constant keys and items without a key by position', function (): void {
        $patcher = new ConfigPatcher;

        $patched = $patcher->set(configFixture(), 'destination.disks', "array_filter(explode(',', (string) env('DISKS', 'local')))");
        $patched = $patcher->set($patched, 'destination.notify.Thing::class', '[]');
        $patched = $patcher->set($patched, 'monitor.0.disks', "['s3']");

        expect($patched)->toContain("'disks' => array_filter(explode(',', (string) env('DISKS', 'local')))")
            ->and($patched)->toContain('Thing::class => []')
            ->and($patched)->toContain("'disks' => ['s3']");
    });

    test('fails when the key no longer exists', function (): void {
        (new ConfigPatcher)->set(configFixture(), 'destination.renamed', 'true');
    })->throws(RuntimeException::class, 'the key [renamed] does not exist');

    test('fails when a parent key no longer exists', function (): void {
        (new ConfigPatcher)->set(configFixture(), 'gone.disks', 'true');
    })->throws(RuntimeException::class, 'the key [gone] does not exist');
});

describe('add', function (): void {
    test('appends a new key to an existing array', function (): void {
        $patched = (new ConfigPatcher)->add(configFixture(), 'destination.extra', 'true');

        expect($patched)->toContain("'extra' => true");
    });

    test('fails when the package now provides the key', function (): void {
        (new ConfigPatcher)->add(configFixture(), 'enabled', 'true');
    })->throws(RuntimeException::class, 'already exists');
});

describe('import', function (): void {
    test('adds the missing imports after the existing ones and skips the present ones', function (): void {
        $patched = (new ConfigPatcher)->import(configFixture(), ['Vendor\Package\Thing', 'App\Enums\Role']);

        expect(substr_count($patched, 'use Vendor\Package\Thing;'))->toBe(1)
            ->and($patched)->toContain("use Vendor\\Package\\Thing;\nuse App\\Enums\\Role;");
    });
});

describe('declareStrictTypes', function (): void {
    test('adds the declaration once', function (): void {
        $patcher = new ConfigPatcher;

        $patched = $patcher->declareStrictTypes($patcher->declareStrictTypes(configFixture()));

        expect(preg_match_all('/declare ?\(strict_types=1\);/', $patched))->toBe(1)
            ->and($patched)->toStartWith("<?php\n\ndeclare");
    });
});
