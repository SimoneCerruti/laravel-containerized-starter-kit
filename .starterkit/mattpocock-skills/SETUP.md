## mattpocock/skills

1. Run the `/setup-matt-pocock-skills` skill once, in the agent (Claude Code or Codex). It asks for the issue tracker, the triage labels and the domain docs layout, then writes `docs/agents/*` and the `## Agent skills` block of `AGENTS.md` / `CLAUDE.md`. The other engineering skills assume that setup.
2. The skills are pinned in `skills-lock.json`. Update them with `npx --yes skills@1.9.1 update`; on a fresh clone restore them with `npx --yes skills@1.9.1 experimental_install`.
3. If you keep GitHub Issues as the tracker, create the triage labels once: `for label in needs-triage needs-info ready-for-agent ready-for-human wontfix; do gh label create "$label"; done`.
4. The skills include a `code-review` skill, the same name as Claude Code's built-in `/code-review`: the project's skill takes its place in this project. To keep the built-in one, remove it: `npx --yes skills@1.9.1 remove code-review -y`.
