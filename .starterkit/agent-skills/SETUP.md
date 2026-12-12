## Agent skills

1. The skills come from `mattpocock/skills`, pinned in `skills-lock.json`. Update them with `npx --yes skills@1.9.1 update`; on a fresh clone restore them with `npx --yes skills@1.9.1 experimental_install`.
2. The skills triage issues with five labels. Create them once in the GitHub repository: `for label in needs-triage needs-info ready-for-agent ready-for-human wontfix; do gh label create "$label"; done`.
3. The domain docs are created lazily by the skills: `GLOSSARY.md` and `docs/adr/` appear when a term or a decision is first settled.
