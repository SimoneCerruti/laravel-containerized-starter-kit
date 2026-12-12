---
name: finish-setup
description: Finish the setup of a project generated from the starter kit. Use right after install, when `SETUP.md` is still open, or when a module added by the kit looks half-wired.
---

The installer cannot change what packages publish or generate. This skill closes that gap in code, for the modules this project chose, and hands the user only what code cannot do.

## Steps

1. **Read the choices.** Read `starter-kit.json` (the answers: `modules`, `permissions`, `two_factor`, `deploy`, ...) and `SETUP.md` if present. The active modules are the keys set to `true`, the `modules` list, and the `permissions` value. Done when you can name every active module.
2. **Sweep leftovers.** Run `grep -rn "__KIT_" . --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=.git` and `git status`. Done when every `__KIT_*__` hit is resolved or explained.
3. **Audit the keys.** The app's `users.id` is a UUID. Every migration that points at a user or at any model with a UUID key (`foreignId`, `foreignIdFor`, `morphs`, `nullableMorphs`, `id()` on a pivot, `unsignedBigInteger` ending in `_id`) must use the UUID variant (`foreignUuid`, `uuidMorphs`, `nullableUuidMorphs`). Check the migrations a package published into `database/migrations`, and the models, factories, seeders and tests that touch them. Done when every such column of every migration is accounted for in your report, fixed or deliberately integer.
4. **Apply the module checks.** For each active module open the matching section of [`checks.md`](checks.md) and apply it. Done when every active module has a verdict: applied, already fine, or handed to the user.
5. **Prove it.** Rebuild the testing database from scratch with `php artisan migrate:fresh --env=testing`, then run the tests for the files you touched, then `vendor/bin/pint --dirty --format agent`. Done when the migrations run clean from scratch and the touched tests pass. A failing test is a finding: report it with the output.
6. **Hand over.** Summarise in three lists: *changed* (file and why), *already fine*, *needs you*. In *needs you* put each step of `SETUP.md` that happens outside the code (accounts, tokens, DNS, server, secrets), one line each with the exact command or value to supply. A secret is the user's to enter: name where it goes and stop there.

## Rules of the work

- Make the smallest change that finishes the wiring; leave the kit's design as it is and ask before changing public behaviour.
- Edit published package files at the entry that needs it, so a package update still applies cleanly.
- Leave the commit to the user: hand over the diff.
