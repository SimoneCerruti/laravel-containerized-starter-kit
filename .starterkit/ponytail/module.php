<?php

declare(strict_types=1);

/*
 * DietrichGebert/ponytail: pushes the agents toward the smallest change that works. An option of
 * the mattpocock/skills module. Claude Code gets the plugin, declared in the project settings and
 * pinned to a tag: its lifecycle hooks keep the mode on in every session and subagent, which the
 * bare skills cannot do. Claude Code offers to install it when the folder is trusted. Codex keeps the
 * skills from the pinned `skills` CLI, for Codex only so Claude Code does not load them twice: its
 * plugin hooks would have to be trusted by hand in `/hooks`.
 */
return [
    'artisan' => [
        'npx --yes skills@1.9.1 add DietrichGebert/ponytail -a codex -y',
    ],
    'json' => [
        'files' => [
            '.claude/settings.json' => [
                'extraKnownMarketplaces.ponytail' => ['source' => ['source' => 'github', 'repo' => 'DietrichGebert/ponytail', 'ref' => 'v5.4.0']],
                'enabledPlugins.ponytail@ponytail' => true,
            ],
        ],
    ],
];
