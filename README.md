# Containerized Starter Kit

A containerized, modular starter kit for Laravel. It starts from a clean Laravel install and, during setup, asks a few questions to decide which dependencies to install and which files to add or modify.

## How it works

1. Create the project from this kit, with the Laravel installer:

   ```bash
   laravel new my-app --using=simonecerruti/containerized-starter-kit --database=pgsql --phpunit
   cd my-app
   ```

   The kit already ships Pest. Despite the name, `--phpunit` only makes the Laravel installer skip its own Pest step, which would otherwise reinstall Pest and rewrite `tests/`. The installer runs `php artisan starter-kit:install` right after creating the project (the `extra.laravel.installer.post-create-project` hook in `composer.json`, which the kit removes when it is done), so with the installer step 2 is not needed. Keep `--database=pgsql`: without it the installer forces `sqlite` for starter kits and, after the kit has run, rewrites `DB_CONNECTION` and comments out `DB_PASSWORD` in `.env`.

   or with Composer:

   ```bash
   composer create-project simonecerruti/containerized-starter-kit my-app --no-install --no-scripts
   cd my-app
   ```

2. With Composer, `composer setup` installs the dependencies, creates the env file and the app key, then runs `php artisan starter-kit:install`, migrates and builds the assets.
3. The command asks for the name, slug, vendor, license, port, timezone, the GitHub repository and the author (both optional), then the application type and the optional features.
4. Based on the answers it:
   - installs the required Composer packages (`require` and `require-dev`);
   - copies the files of the selected modules;
   - injects code fragments into the shared files (e.g. `User`, `AppServiceProvider`);
   - replaces the `__KIT_*__` placeholders;
   - writes the `LICENSE` file for the chosen license and sets the license, repository links and author in `composer.json` and `package.json`;
   - updates `.env`, `.env.example`, `composer.json` and `package.json`.
5. When the installation is done the kit removes itself, and this README is replaced by one that contains only the project name.

## Structure

Each module lives in `.starterkit/<module>/` and contains:

- `files/`: files copied to the project root, keeping the same path (placeholders are replaced in file names too);
- `SETUP.md` (optional, plus `SETUP.<variant>.md`): the steps to do outside the app (accounts, tokens, DNS, server). If the user accepts the last install question they are composed into `SETUP.md` in the project root, which outlives the kit;
- `module.php`: the manifest. Keys: `require`, `require-dev`, `fragments` (file => marker => code, or a path to a file in the module), `replace`, `env`, `env_local` (`.env` only, for secrets), `artisan`, `config` (see below), `json`, `with` (a partial manifest merged only when a companion module is active), `variants` (e.g. the `filament` plugin packages or the Socialite providers) and `when_disabled` (files and packages to remove when the module is not selected). Prefer adding things from the module (files, fragments on a `@kit:` marker, e.g. `# @kit:gitignore`) over shipping them in the base and removing them with `when_disabled`; `replace` is for edits of existing text. The base files carry only the markers: a module adds its own lines there, including the entries of shared JSON files (`json.files`: `file => dotted.path => value`, a list is appended to the list already there).

`core` is always installed. The others depend on the answers:

| Area | Modules |
| --- | --- |
| Back office | `filament`, `email-domain`, `force-password-change`, `user-invitation` (users get an email to set their own password; needs `force-password-change`), `filament-mfa`, `mfa-reset`, `login-audit` |
| Languages and routes | `multilingual`, `localized-routes`, `translatable` |
| Access | `permission`, `shield`, `socialite` |
| Data and files | `money`, `media-library`, `settings`, `tags`, `standards`, `backup`, `csv`, `pdf`, `scout`, `sitemap` |
| Integrations | `saloon`, `slack`, `newsletter`, `cloudflare` |
| Operations | `deploy`, `debugbar`, `nightwatch` |
| AI tooling | `ai-tooling`, `codegraph`, `mattpocock-skills`, `ponytail` |

### Package files

Whatever a package can publish itself (configs, migrations, workflows, assets) is published by the package's own command during the installation (`artisan` in the manifest), never shipped as a copy: a copy would drift from the installed version. When the kit needs a different value it changes single entries of the published file with the manifest's `config` key (`file => ['strict_types', 'use', 'set', 'add']`, keys addressed by dotted path), done by `ConfigPatcher`, which uses `nikic/php-parser` and keeps the file formatting. `nikic/php-parser` is a dependency of the kit only: the installer removes it from the generated project. The kit's own configs, with no package behind them, are ordinary module files.

The shared files contain `@kit:<name>` markers (e.g. `// @kit:user-traits`): that is where the modules inject their code. Unused markers are removed at the end of the installation.

## Placeholders

| Placeholder | Meaning |
| --- | --- |
| `__KIT_APP_NAME__` | Application name |
| `__KIT_APP_SLUG__` | Slug (Docker images, database, network) |
| `__KIT_VENDOR__` | Vendor (Docker image) |
| `__KIT_APP_LICENSE__` | License |
| `__KIT_APP_PORT__` | Local port (`80` or higher) |
| `__KIT_VITE_PORT__`, `__KIT_FORWARD_DB_PORT__`, `__KIT_FORWARD_MAILPIT_PORT__`, `__KIT_FORWARD_MAILPIT_DASHBOARD_PORT__` | Vite, database and Mailpit ports: their defaults (5173, 5432, 1025, 8025) shifted by `port - 80` |
| `__KIT_APP_ACTUAL_TIMEZONE__` | The users' real timezone |
| `__KIT_GH_REPOSITORY__` | GitHub repository (`owner/repo`); also sets `homepage`, `support` and the npm `repository` |
| `__KIT_YEAR__`, `__KIT_LICENSE_HOLDER__` | Install year and copyright holder (author name, or the vendor) used in the generated `LICENSE` |
| `__KIT_GH_TOKEN__`, `__KIT_CONTEXT7_API_KEY__` | Tokens for the AI tooling, in `.env` only |
| `__KIT_PANEL_ID__`, `__KIT_PANEL_CLASS__` | Id and class prefix of the Filament panel |
| `__KIT_DEFAULT_LOCALE__`, `__KIT_LOCALE_CASES__` | Default language and the `Locale` enum cases |
| `__KIT_ALLOWED_EMAIL_DOMAINS__`, `__KIT_MFA_REQUIRED__` | Panel email domains and whether 2FA is mandatory |

`composer.json` and `package.json` contain no placeholders, because the kit must stay publishable: they are edited with `composer config` and `npm pkg` during the installation.

## What it includes

- Docker environment for development and production (nginx, php-fpm, supervisor, cron, PostgreSQL 19) and a devcontainer.
- GitHub workflows: a single quick `PR checks` job on every pull request (changed paths, secret scan, dependency audit, Pint, plus the changelog and compose-policy checks with `deploy`), the tests, the image scan and the weekly full secret scan and dependency audit, plus a weekly (non-blocking) mutation testing run. Pull requests only re-run the tests affected by their changes (Pest TIA), using a baseline graph recorded on the default branch by `tia-baseline.yml`. The default branch is `main`, or `staging` with `deploy` (the deploy flow has no `main`): the installer writes it in the workflows and in `tests/Pest.php`. The heavy workflows run on a self-hosted runner when the repository variable `CI_RUNNER` is `self-hosted` (documented in `deploy/README.md`).
- Optional `deploy` module: release flow (changelog, versioning, hotfixes), image build to Docker Hub and zero-downtime deploys to a shared VPS behind Traefik, through GitHub Actions and a single SSH gateway on the server, which lives in its own repository ([laravel-deploy-gateway](https://github.com/SimoneCerruti/laravel-deploy-gateway)) and is installed once per server. The generated project documents the design, the decisions and the server and GitHub setup in `deploy/README.md`.
- A `finish-setup` agent skill (`.claude/skills/finish-setup`), always shipped: it reads `starter-kit.json` and `SETUP.md`, fixes in code what the installer cannot (for example integer keys in migrations published by packages while the app uses UUIDs), checks each active module and lists what only the user can do.
- Quality tooling: Pest (arch, mutation, type coverage), PHPStan/Larastan, Rector, Pint.
- Application base: actions, activity log, security headers, query logger, model concerns (`HasBlameable`, `LogsAllDirtyChanges`) and macros.

## Developing the kit

The kit's own tests run inside the container:

```bash
composer test
```
