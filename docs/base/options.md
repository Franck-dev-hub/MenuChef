---
name: options
description: "What each base option adds. The options of this project are in .base.lock."
---

# Options

| Option | Adds | Use |
|---|---|---|
| preprod | Preprod stack behind basic auth | Deployed from rc tags, see [deployment](deployment.md) |
| redis | Cache and session Redis instances | Nothing to do: cache and sessions use them |
| auth | Sign-up, login, remember me, password reset, 2FA, `User` entity, bearer token for native builds | `castor backend:console app:user:create <email> <username> [--admin]`, guards `signedIn` and `visitor` |
| interest | "I'm interested" buttons on the features not built yet, counted per account and page. Needs auth | See [back-office](back-office.md#feature-interest) |
| messenger | Async transport in Postgres, a worker | Route messages in `config/packages/messenger.yaml` |
| mailpit | Mailer, Mailpit in dev, error reports | Mails at `/_dev/mail/`; in prod set `MAILER_DSN`, `MAILER_FROM`, `ERROR_REPORT_TO` |
| pgadmin | pgAdmin in dev | `/_dev/pgadmin/` |
| redisinsight | RedisInsight in dev | `/_dev/redis/` |
| meilisearch | Meilisearch, reached by the api | Inject `Meilisearch\Client` |
| playwright | End-to-end tests, accessibility included | `castor tests:e2e`, tests in `apps/frontend/e2e/`. `e2e/base/` belongs to the base: WCAG 2.2 AA rules on the sitemap pages and the settings, reflow at 320px, text spacing, skip link, dialog focus |
| matomo | Self-hosted Matomo at `/matomo/`, no cookie, opt-out on the cookies page | `proxy_uri_header = 1` in its config, site 1. In prod, its interface needs [an allowed address](deployment.md#back-office-addresses) |
| back-office | Back office at `/admin`: accounts, feature interest with the interest option, logs, maintenance, data export | See [back-office](back-office.md) |
| android | Capacitor build: an APK to download, an AAB for the Play Store | See [native-builds](native-builds.md) |
| desktop | Electron builds: deb, rpm, pacman, AppImage, a Windows installer | See [native-builds](native-builds.md) |

Secrets of an option are `change-me` in `.env`: `castor setup:env` writes dev values.\
The deploy refuses to start while one is still `change-me` on the server.

## Traps

- The cookies page promises a truncated IP and 25 months of data: Matomo keeps everything until
  [manual-steps](manual-steps.md) sets it.
- The messenger worker gets the env of `docker/compose.yaml` only.
  A handler that mails or searches needs `MAILER_DSN` or `MEILI_MASTER_KEY` added to `worker`
  in `docker/compose.project.yaml`.
