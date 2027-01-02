---
name: options
description: "What each base option adds. The options of this project are in .base.lock."
---

# Options

| Option | Adds | Use |
|---|---|---|
| preprod | Preprod stack behind basic auth | Deployed from rc tags, see [deployment](deployment.md) |
| redis | Cache and session Redis instances | Nothing to do: cache and sessions use them |
| auth | Sign-up, login, remember me, password reset, 2FA, `User` entity, bearer token for native builds | `castor backend:console app:user:create <email> <username>`, `app:user:promote <email>`, guards `signedIn` and `visitor` |
| google | A "Continue with Google" button on the login and sign-up pages, and in Settings. Needs auth | Set its two keys, see [manual-steps](manual-steps.md#8-google-sign-in). Without them, no button and nothing sent to Google |
| interest | "I'm interested" buttons on the features not built yet, counted per account and page. Needs auth | See [back-office](back-office.md#feature-interest) |
| messenger | Async transport in the database, a worker | Route messages in `config/packages/messenger.yaml` |
| mailpit | Mailer, Mailpit in dev, error reports | Mails at `/_dev/mail/`; in prod set `MAILER_DSN`, `MAILER_FROM`, `ERROR_REPORT_TO` |
| phpmyadmin | phpMyAdmin in dev, signed in as the owner of the tables | `/_dev/phpmyadmin/` |
| redisinsight | RedisInsight in dev | `/_dev/redis/` |
| profiler | Symfony profiler in dev, linked from the last API error of the environment toolbar. Twig comes along in prod too: its recipe registers it everywhere | `/_profiler/` |
| meilisearch | Meilisearch, reached by the api | Inject `Meilisearch\Client` |
| playwright | End-to-end tests, accessibility included | `castor tests:e2e`, tests in `apps/frontend/e2e/`. `e2e/base/` belongs to the base: WCAG 2.2 AA rules on the sitemap pages and the settings, reflow at 320px, text spacing, skip link, dialog focus |
| matomo | Self-hosted Matomo at `/matomo/`, no cookie, opt-out on the cookies page | Site 1. In prod, its interface needs [an allowed address](deployment.md#back-office-addresses) |
| back-office | Back office at `/admin`: accounts, feature interest with the interest option, logs, maintenance, data export | See [back-office](back-office.md) |
| android | Capacitor build: an APK to download, an AAB for the Play Store | See [native-builds](native-builds.md) |
| desktop | Electron builds: deb, rpm, pacman, AppImage, a Windows installer | See [native-builds](native-builds.md) |

Secrets of an option are `change-me` in `.env`: `castor setup:env` writes dev values.\
The deploy refuses to start while one is still `change-me` on the server.

## Traps

- `castor setup:env` does not fill `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`, and the deploy does not ask for them: both come from Google, and empty means off.
- An outside login of the project's own is one class that implements `ExternalProvider`, in the api, and `provideExternalProvider()` in `app.config.ts`, with a logo in `public/external/`.
- With auth, no one can sign up until `MAILER_DSN` names a real mail server: the account opens from a mailed link, and sign-up refuses with a clear message meanwhile.
- The messenger worker gets the env of `docker/compose.yaml` only.
  A handler that mails or searches needs `MAILER_DSN` or `MEILI_MASTER_KEY` added to `worker` in `docker/compose.project.yaml`.
