<?php

declare(strict_types=1);

/*
 * DietrichGebert/ponytail: skills that push the agents toward the smallest change that works. An
 * option of the mattpocock/skills module, installed with the same pinned `skills` CLI and the same agents. The
 * skills are installed, not the Claude Code or Codex plugin: the plugin only installs through
 * interactive commands, and its lifecycle hooks would have to be trusted by hand.
 */
return [
    'artisan' => [
        'npx --yes skills@1.9.1 add DietrichGebert/ponytail -a codex -a claude-code -y',
    ],
];
