# Module checks

One section per module. Apply the sections of the active modules only. Each ends with what *done* means.

## Any module that publishes a migration

Read the published migration next to its model. A UUID key on `users` means every reference to a user, and every polymorphic reference to a UUID model, is `uuid`. Done when the table is created from scratch and a factory-built row round-trips.

## permission, shield

Roles and permissions use UUID models. Check `model_has_roles`, `model_has_permissions` and any `team_foreign_key` column are `uuid`, and that the `Role` enum values match the seeded roles. With `shield`, run `php artisan shield:generate --all` once the Filament resources exist, then check the super admin role is created by the seeder or an install command. Done when a role assigned to a user is read back by `hasRole`.

## login-audit, activity log

The `activity_log` morph columns (`subject`, `causer`) are `uuid`. Done when an activity logged for a user has the user's id in `causer_id`.

## media-library, tags, settings, newsletter, scout

Read the module's published migration and its model concerns for integer keys (step 3). `tags` and `media-library` are polymorphic and the most likely to need it. With `scout`, check `SCOUT_PREFIX` and the Meilisearch key in `.env.example`.

## filament, filament-mfa, force-password-change, user-invitation

Check the panel provider loads (`php artisan route:list --path=<panel id>`), `users` has the columns the active modules add (`password_changed_at`, MFA columns), and the mail settings can send. With `user-invitation`, `php artisan users:invite` must send a mail to Mailpit. Done when a user created by `users:invite` can set a password from the mailed link.

## multilingual, localized-routes, translatable

The `Locale` enum cases equal the chosen locales and the default locale is set. Check `lang/` has a file or JSON for each locale. Done when every locale renders the home page.

## pdf

The default driver renders through a headless browser: the `Dockerfile` must install Chromium and Node. Done when the image builds and a PDF renders.

## deploy, cloudflare, backup, nightwatch, slack, socialite, sitemap

These need accounts, tokens or servers: hand each `SETUP.md` step of the module to the user (step 6). In code, check only that every variable the module added to `.env.example` is listed in the secrets of `deploy/README.md`.

## ai-tooling, codegraph, mattpocock-skills, ponytail

Check `.mcp.json` and `boost.json` exist and `composer ai:update` ran. Tokens go in `.env` only; if one is empty, list it under *needs you*.
