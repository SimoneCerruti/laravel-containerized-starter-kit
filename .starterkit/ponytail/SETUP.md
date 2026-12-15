## Ponytail

1. Claude Code: the plugin is declared in `.claude/settings.json`, pinned to a tag of `DietrichGebert/ponytail`. Trust the folder and accept the install Claude Code offers, then start a new session. Its hooks need `node` on the PATH of the shell Claude Code runs in. Update it by moving the `ref` in `extraKnownMarketplaces.ponytail`.
2. Codex: the skills come from `DietrichGebert/ponytail` and are pinned in `skills-lock.json`, next to the mattpocock/skills: update them with `npx --yes skills@1.9.1 update`.
3. `ponytail-task-to-pr` pushes branches and posts on GitHub: run it only by name (`/ponytail-task-to-pr`), never let an agent start it on its own.
