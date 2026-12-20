---
name: options
description: "What each base option adds. The options of this project are in .base.lock."
---

# Options

| Option | Adds | Use |
|---|---|---|
| preprod | Preprod stack behind basic auth | Deployed from rc tags, see [deployment](deployment.md) |
| redis | Cache and session Redis instances | Nothing to do: cache and sessions use them |
| auth | Sign-up, login, remember me, password reset, `User` entity | `castor backend:console app:user:create <email> <username> [--admin]`, guards `signedIn` and `visitor` |
| messenger | Async transport in Postgres, a worker | Route messages in `config/packages/messenger.yaml` |
| mailpit | Mailer, Mailpit in dev, error reports | Mails at `/_dev/mail/`; in prod set `MAILER_DSN`, `MAILER_FROM`, `ERROR_REPORT_TO` |
| pgadmin | pgAdmin in dev | `/_dev/pgadmin/` |
| redisinsight | RedisInsight in dev | `/_dev/redis/` |
| meilisearch | Meilisearch, reached by the api | Inject `Meilisearch\Client` |
| playwright | End-to-end tests | `castor tests:e2e`, tests in `apps/frontend/e2e/` |
| matomo | Self-hosted Matomo at `/matomo/` | `proxy_uri_header = 1` in its config, site 1 |
| easyadmin | Back office at `/admin` | Log in with a `ROLE_ADMIN` account first |

Secrets of an option are `change-me` in `.env`: `castor setup:env` writes dev values.\
The deploy refuses to start while one is still `change-me` on the server.

## Traps

- Matomo is public from its first deploy: finish its install wizard at once, before anyone else.
- The messenger worker gets the env of `docker/compose.yaml` only.
  A handler that mails or searches needs `MAILER_DSN` or `MEILI_MASTER_KEY` added to `worker`
  in `docker/compose.project.yaml`.
