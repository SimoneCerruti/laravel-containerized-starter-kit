<?php

declare(strict_types=1);

/*
 * The engineering agent skills of mattpocock/skills, part of the AI tooling. The command pins the
 * `skills` CLI version and names the agents: `codex` next to `claude-code` makes the skills live in
 * `.agents/skills` with `.claude/skills` symlinks to them. Never use `--all` or `@latest`. The module
 * ships no files: the per-repo setup (issue tracker, triage labels, domain docs under `docs/agents`)
 * is written by the `/setup-matt-pocock-skills` skill, which SETUP.md tells to run, so it never goes
 * out of date with the skills.
 */
return [
    'artisan' => [
        'npx --yes skills@1.9.1 add mattpocock/skills -a codex -a claude-code -y',
    ],
];
