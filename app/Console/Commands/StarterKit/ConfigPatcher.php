<?php

declare(strict_types=1);

namespace App\Console\Commands\StarterKit;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\DeclareItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\CloningVisitor;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;
use RuntimeException;

/**
 * Changes single entries of a published config file, leaving everything else (the package's own values,
 * comments and formatting) as the installed version of the package wrote it.
 *
 * An entry is addressed by a dotted path of its keys: `'backup.destination.disks'`. A class constant key is
 * written as in the source (`'notifications.notifications.BackupHasFailedNotification::class'`), and an item
 * without a key by its position (`'monitor_backups.0.disks'`).
 * `set()` fails when the entry no longer exists, so a package that renames or moves a key breaks the
 * install loudly instead of leaving a stale copy of the old default.
 */
final class ConfigPatcher {
    /**
     * Replaces the value of an existing entry with a PHP expression.
     */
    public function set(string $contents, string $path, string $expression): string {
        return $this->transform($contents, function (array $statements) use ($path, $expression): void {
            $segments = explode('.', $path);
            $key = (string) array_pop($segments);
            $item = $this->itemAt($this->arrayAt($statements, $segments, $path), $key);

            if (! $item instanceof ArrayItem) {
                throw new RuntimeException("Cannot set config [{$path}]: the key [{$key}] does not exist (did the package change it?).");
            }

            $item->value = $this->expression($expression);
        });
    }

    /**
     * Appends a new entry, keyed by a string, to an existing array.
     */
    public function add(string $contents, string $path, string $expression): string {
        return $this->transform($contents, function (array $statements) use ($path, $expression): void {
            $segments = explode('.', $path);
            $key = (string) array_pop($segments);
            $array = $this->arrayAt($statements, $segments, $path);

            if ($this->itemAt($array, $key) instanceof ArrayItem) {
                throw new RuntimeException("Cannot add config [{$path}]: the key [{$key}] already exists (does the package now provide it?).");
            }

            $array->items[] = new ArrayItem($this->expression($expression), new String_($key));
        });
    }

    /**
     * Adds `use` imports that are not there yet, after the last one (or at the top of the file).
     *
     * @param  list<string>  $classes
     */
    public function import(string $contents, array $classes): string {
        return $this->transform($contents, function (array &$statements) use ($classes): void {
            foreach ($classes as $class) {
                if ($this->importsClass($statements, $class)) {
                    continue;
                }

                $import = new Use_([new UseItem(new Name($class))]);
                $position = $this->importPosition($statements);

                array_splice($statements, $position, 0, [$import]);
            }
        });
    }

    public function declareStrictTypes(string $contents): string {
        return $this->transform($contents, function (array &$statements): void {
            foreach ($statements as $statement) {
                if ($statement instanceof Declare_ && collect($statement->declares)->contains(fn (DeclareItem $declare): bool => $declare->key->toString() === 'strict_types')) {
                    return;
                }
            }

            array_unshift($statements, new Declare_([new DeclareItem(new Identifier('strict_types'), new Int_(1))]));
        });
    }

    /**
     * @param  callable(array<int, Stmt>&): void  $change
     */
    private function transform(string $contents, callable $change): string {
        $parser = (new ParserFactory)->createForNewestSupportedVersion();
        $original = $parser->parse($contents) ?? [];
        $tokens = $parser->getTokens();

        $statements = array_values(array_filter(
            (new NodeTraverser(new CloningVisitor))->traverse($original),
            fn (Node $node): bool => $node instanceof Stmt,
        ));
        $change($statements);

        return (new Standard)->printFormatPreserving($statements, $original, $tokens);
    }

    private function expression(string $expression): Expr {
        $statements = (new ParserFactory)->createForNewestSupportedVersion()->parse('<?php return '.$expression.';') ?? [];
        $return = $statements[0] ?? null;

        if (! $return instanceof Return_ || ! $return->expr instanceof Expr) {
            throw new RuntimeException("Cannot parse the config expression [{$expression}].");
        }

        return $return->expr;
    }

    /**
     * @param  array<int, Stmt>  $statements
     * @param  list<string>  $segments
     */
    private function arrayAt(array $statements, array $segments, string $path): Array_ {
        $array = null;

        foreach ($statements as $statement) {
            if ($statement instanceof Return_ && $statement->expr instanceof Array_) {
                $array = $statement->expr;
            }
        }

        if (! $array instanceof Array_) {
            throw new RuntimeException("Cannot change config [{$path}]: the file does not return an array.");
        }

        foreach ($segments as $segment) {
            $value = $this->itemAt($array, $segment)?->value;

            if (! $value instanceof Array_) {
                throw new RuntimeException("Cannot change config [{$path}]: the key [{$segment}] does not exist or is not an array (did the package change it?).");
            }

            $array = $value;
        }

        return $array;
    }

    private function itemAt(Array_ $array, string $key): ?ArrayItem {
        $position = 0;

        foreach ($array->items as $item) {
            if ($item->key === null) {
                if (ctype_digit($key) && $position++ === (int) $key) {
                    return $item;
                }

                continue;
            }

            if ($this->keyName($item->key) === $key) {
                return $item;
            }
        }

        return null;
    }

    private function keyName(Expr $key): ?string {
        return match (true) {
            $key instanceof String_ => $key->value,
            $key instanceof ClassConstFetch && $key->class instanceof Name && $key->name instanceof Identifier => $key->class->getLast().'::'.$key->name->toString(),
            default => null,
        };
    }

    /**
     * @param  array<int, Stmt>  $statements
     */
    private function importsClass(array $statements, string $class): bool {
        foreach ($statements as $statement) {
            if ($statement instanceof Use_ && collect($statement->uses)->contains(fn (UseItem $use): bool => $use->name->toString() === ltrim($class, '\\'))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, Stmt>  $statements
     */
    private function importPosition(array $statements): int {
        $position = 0;

        foreach ($statements as $index => $statement) {
            if ($statement instanceof Use_) {
                $position = $index + 1;
            } elseif ($position === 0 && $statement instanceof Declare_) {
                $position = $index + 1;
            }
        }

        return $position;
    }
}
