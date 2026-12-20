---
name: dev-commands
description: "Castor tasks of the dev stack: setup, run, test, lint, CI."
---

# Dev commands

| Task | Does |
|---|---|
| `castor setup` | `.env.local` secrets, stack built and started, dependencies, migrations |
| `castor up` / `castor stop` | Start or stop the dev stack |
| `castor docker:down --volumes` | Remove the stack and its data |
| `castor docker:logs <service>` | Follow the logs of one service |
| `castor backend:console <args>` | `bin/console` in the api container |
| `castor backend:migrate-diff` then `castor backend:migrate` | Write then run a migration |
| `castor tests:all` | PHPUnit and Vitest |
| `castor tests:backend:infection` | Mutation testing; the CI runs it on the lines a PR changes |
| `castor lint:all [--fix]` | Every linter, fixing what can be fixed |
| `castor ci:all` | What the CI runs, the image builds included |

The web app answers on `http://menuchef.test`.\
docker-gen-hosts writes that name in `/etc/hosts`, from the `DOMAIN_NAME` of the Caddy container.\
Without it, use `http://localhost:8093`.\
The styleguide is on `/<lang>/_styleguide`.\
Commands run in containers: the host needs Docker and Castor only.\
`.githooks/pre-push` runs `castor ci:all`.
