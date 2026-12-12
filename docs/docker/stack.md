---
name: stack
description: Services, ports, variables and commands of the development stack.
related:
  - ../api/skeleton.md
---

`compose.yaml`, at the repository root, runs the whole application for development.
Start it from the root with one command:

```bash
docker compose up -d
```

| Service       | Image                                        | Role                                                    |
|---------------|----------------------------------------------|---------------------------------------------------------|
| `api`         | `apps/api/Dockerfile`, FrankenPHP, PHP 8.5   | Serves `apps/api` in plain HTTP on port 8080 inside     |
| `frontend`    | `apps/frontend/Dockerfile`, `node:24-alpine` | Runs the Vite dev server of `apps/frontend`             |
| `database`    | `postgres:19.0-alpine`                       | PostgreSQL, data kept in the `database_data` volume     |
| `mailpit`     | `axllent/mailpit:v1.29.7`                    | Catches the mail sent in development                    |
| `meilisearch` | `getmeili/meilisearch:v1.29.0`               | Search engine, in `development` mode with its web panel |

- Each start runs `composer install` in `api` and `npm ci` in `frontend`, so a changed lock file is always installed.
- `api` and `frontend` run as `${UID:-1000}:${GID:-1000}`, so `vendor/`, `var/` and `node_modules/` belong to the machine's user.
  Both images create a user `app` at that uid and gid at build, so `whoami` and `$HOME` work.
  With another UID, run `env UID=<uid> GID=<gid> docker compose up -d --build`, as bash and zsh refuse to change `UID`.
  A stack built before this change, or with another UID, needs `docker compose up -d --build` once.
- `api` waits until `database` is healthy.
- `api` and `frontend` healthchecks probe every 2 seconds while starting, then every 30 seconds.
  `castor start` waits for them, `docker compose up -d` alone does not.
  It fails, naming a container not ready after `start_period` (5 minutes) and 3 more probes.

## Ports

Only three ports are published, on `127.0.0.1`:

| Address                 | Service       | Variable           |
|-------------------------|---------------|--------------------|
| http://localhost:5173   | `frontend`    | `FRONT_PORT`       |
| http://localhost:8025   | `mailpit`     | `MAILPIT_PORT`     |
| http://localhost:7700   | `meilisearch` | `MEILISEARCH_PORT` |

The API is reached through the front's `/api` relay, as on http://localhost:5173/api/docs.
PostgreSQL has no port on the machine.
A second stack running at the same time sets other values for these variables, and its own `COMPOSE_PROJECT_NAME`.

## Credentials

The committed credentials are development values only.

- PostgreSQL: user, password and database `menuchef`, the same as `DATABASE_URL` in `apps/api/.env`.
- Meilisearch: the master key `menuchef-development-master-key`, set in `compose.yaml`.

Production gets its own values, outside Git.

## Commands

| Task                      | Command                                          |
|---------------------------|--------------------------------------------------|
| Start the stack           | `docker compose up -d`                           |
| See the services          | `docker compose ps`                              |
| Run a console command     | `docker compose exec api bin/console <command>`  |
| Run a front script        | `docker compose exec frontend npm run <script>`  |
| Stop and keep the data    | `docker compose stop`                            |
