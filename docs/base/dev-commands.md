---
name: dev-commands
description: "Castor tasks of the dev stack: setup, run, test, lint, CI."
---

# Dev commands

| Task | Does |
|---|---|
| `castor setup` | `.env.local` secrets, stack built and started, dependencies, migrations, dev accounts |
| `castor up` / `castor stop` | Start or stop the dev stack |
| `castor docker:down --volumes` | Remove the stack and its data |
| `castor terminal:backend`, `:frontend`, `:database`, `:caddy` | Open a shell in that container |
| `castor terminal <service>` | The same for any other service, such as `redis-cache` |
| `castor docker:logs <service>` | Follow the logs of one service |
| `castor backend:console <args>` | `bin/console` in the api container |
| `castor backend:migrate-diff` then `castor backend:migrate` | Write then run a migration |
| `castor backend:fixtures` | Load the dev fixtures without wiping the database |
| `castor reset` | Wipe the dev database, replay the migrations, load the fixtures |
| `castor tests:all` | PHPUnit and Vitest |
| `castor tests:backend:infection` | Mutation testing; the CI runs it on the lines a PR changes |
| `castor lint:all [--fix]` | Every linter, fixing what can be fixed |
| `castor ci` | The checks of a push: lint, security, unit tests and the main browser tests. Over 2 minutes, it fails |
| `castor ci:full` | Every check: the image builds and every browser test too. Run it before a release: GitHub does not |

The web app answers on `http://menuchef.test`.\
docker-gen-hosts writes that name in `/etc/hosts`, from the `DOMAIN_NAME` of the Caddy container.\
Without it, use `http://localhost:8093`.\
The coloured corner at the bottom left opens the environment toolbar: the branch served, the dev
tools, the dev accounts to sign in as in one click, the theme and the language.\
The styleguide is on `/<lang>/_styleguide`.\
Commands run in containers: the host needs Docker and Castor only.\
`.githooks/pre-push` runs `castor ci`.\
A browser test joins it with the tag `@main`: keep it for what the app cannot live without.

## Database

MariaDB has two accounts: the app's reads and writes rows, the owner's changes the tables.\
Castor runs the migrations as the owner. `backend:console` runs as the app: a command that creates
or drops a table fails there.\
In SQL written by hand, use a named parameter only once per query: MariaDB prepares it itself.\
Text compares exactly, case and accents included. A search adds `COLLATE utf8mb4_unicode_ci`.

## Dev accounts

With the auth option, `castor setup` and `castor reset` create two accounts, in dev only:

| Account | Email | Password |
|---|---|---|
| Admin, opens `/admin` | `admin@menuchef.test` | `tabula-dev-password` |
| User | `user@menuchef.test` | `tabula-dev-password` |

`/admin` asks for 2FA: the dev admin has it on, with the secret `TABULADEVADMINTWOFACTORSECRETKEY`.\
`castor 2fa` shows the current code, or type the secret in an authenticator app (Aegis).

The fixtures bundle is a dev dependency: a preprod or prod build has neither the bundle nor the accounts.\
There, `bin/console app:user:create <email> <username>` in the api container makes an account, and
`app:user:promote <email>` makes it an admin once its 2FA is on.\
A project adds its own fixtures in `apps/api/src/DataFixtures/`: a new class is its own file.\
`--append` never wipes: a fixture checks what is already there, as `DevAccountsFixtures` does.

