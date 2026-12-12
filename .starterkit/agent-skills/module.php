<?php

declare(strict_types=1);

/*
 * The engineering agent skills of mattpocock/skills, part of the AI tooling. The command pins the
 * `skills` CLI version and names the agents: `codex` next to `claude-code` makes the skills live in
 * `.agents/skills` with `.claude/skills` symlinks to them. Never use `--all` or `@latest`. The files
 * are the setup those skills ask for (issue tracker, triage labels, domain docs) already answered,
 * and the guideline that points Boost to them.
 */
return [
    'artisan' => [
        'npx --yes skills@1.9.1 add mattpocock/skills -a codex -a claude-code -y',
    ],
];
