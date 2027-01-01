---
name: manual-steps
description: "One-off GitHub, Renovate and server settings of a new project, in order."
related:
  - deployment.md
  - dependency-updates.md
---

# Manual steps

Done once per project, in this order: each step needs the one before.

## 1. Repository settings

- Default branch `develop`: Renovate and pull requests start from it.
- Settings > General: tick « Allow auto-merge », or Renovate cannot merge a green pull request.
- Settings > Security: secret scanning and push protection on.
- The Telegram secrets of [dependency-updates](dependency-updates.md), from the deploy env file of the server:

```sh
gh secret set -R franck-dev-hub/menuchef -f ~/.config/menuchef-deploy/env
```

`gh secret set` without `-f` reads the value from the keyboard: a shell without one, such as an agent's, stores an empty secret without an error.

## 2. First push, before any ruleset

Push `develop` straight away: `CI images` builds `ci/php`, which the `Backend` job runs in.\
A ruleset first would require `Backend` on a pull request that cannot pass without that image.

```sh
docker manifest inspect ghcr.io/franck-dev-hub/menuchef/ci/php:latest > /dev/null && echo ok
```

If the image is missing, rerun the `CI images` run.
The first push of a package can create it without the `latest` tag.

## 3. Rulesets

The branch ruleset makes `develop` take pull requests only, with the CI green.\
The tag ruleset lets only the admin role create, move or delete a `v*` tag.

```sh
gh api --method POST repos/franck-dev-hub/menuchef/rulesets --input - <<'EOF'
{"name": "develop: CI required", "target": "branch", "enforcement": "active",
 "conditions": {"ref_name": {"include": ["refs/heads/develop"], "exclude": []}},
 "rules": [{"type": "deletion"}, {"type": "non_fast_forward"},
  {"type": "pull_request", "parameters": {"required_approving_review_count": 0,
   "dismiss_stale_reviews_on_push": false, "require_code_owner_review": false,
   "require_last_push_approval": false, "required_review_thread_resolution": false}},
  {"type": "required_status_checks", "parameters": {"strict_required_status_checks_policy": false,
   "required_status_checks": [{"context": "Backend", "integration_id": 15368},
    {"context": "Frontend", "integration_id": 15368},
    {"context": "Docker build (api)", "integration_id": 15368},
    {"context": "Docker build (frontend)", "integration_id": 15368}]}}]}
EOF
gh api --method POST repos/franck-dev-hub/menuchef/rulesets --input - <<'EOF'
{"name": "Release tags", "target": "tag", "enforcement": "active",
 "conditions": {"ref_name": {"include": ["refs/tags/v*"], "exclude": []}},
 "rules": [{"type": "creation"}, {"type": "update"}, {"type": "deletion"}],
 "bypass_actors": [{"actor_id": 5, "actor_type": "RepositoryRole", "bypass_mode": "always"}]}
EOF
```

`integration_id` 15368 is GitHub Actions: a check of the same name from another app does not count.
`actor_id` 5 is the admin role.

## 4. Renovate

On the Mend portal (developer.mend.io), for the account:

| Setting               | Value | Why                                                 |
|-----------------------|-------|-----------------------------------------------------|
| Silent mode           | off   | Renovate opens pull requests                        |
| Automated PRs         | on    | same                                                |
| Require config file   | on    | a repository without `renovate.json` gets none      |
| Create onboarding PRs | off   | the base already writes `renovate.json`             |

Its « Dependency Dashboard » issue stays open: its boxes force or recreate a pull request.

## 5. First rc

Tag it as [deployment](deployment.md) says, then check the `api` and `frontend` packages are public on GitHub: the server reads the registry without an account.

## 6. Android keystore

With the android option, before the first rc tag.
The key signs every release for good: Android refuses an update signed by another one.

```sh
keytool -genkeypair -keystore release.jks -alias upload -keyalg RSA -keysize 4096 \
  -validity 10000 -dname "CN=MenuChef"
gh secret set ANDROID_KEYSTORE_BASE64 -R franck-dev-hub/menuchef < <(base64 -w0 release.jks)
gh secret set ANDROID_KEYSTORE_PASSWORD -R franck-dev-hub/menuchef
gh secret set ANDROID_KEY_ALIAS -R franck-dev-hub/menuchef --body upload
gh secret set ANDROID_KEY_PASSWORD -R franck-dev-hub/menuchef
```

Both password secrets take the one keytool asked for: a PKCS12 keystore has a single password.\
Keep `release.jks` and its password in a password manager, out of the repository.\
Lost, it ends every update of the installed app: its users would have to uninstall it.

For the Play Store, upload the AAB of a release by hand: Play App Signing then keeps its own key.

After the first rc tag, make the `downloads-desktop` and `downloads-android` packages public on GitHub, as the `api` one: the server pulls them without an account.

With the desktop option, install Node.js on the server: its macOS build needs `node` and `corepack`.
Commit `apps/desktop/pnpm-lock.yaml`: the build installs from it.

## 7. Server

Install it as [deployment](deployment.md) says.

Set `CADDY_TRUSTED_PROXIES` in `.env.prod.local`: left at its default, a client of the home network chooses the address the limits, the logs and the `/admin` filter see.\
See [deployment](deployment.md#back-office-addresses).

With the matomo or back-office option, `/matomo/` and `/admin` answer 403 until `.env.prod.local` lists the allowed addresses: see [deployment](deployment.md#back-office-addresses).

With the matomo option, finish its install wizard at `/matomo/`.

With the auth option, set `MAILER_DSN` and `MAILER_FROM` in `.env.preprod.local` and `.env.prod.local`: at `null://null`, sign-up is refused, as its mailed link could not leave.\
Without a mail server yet, `bin/console app:user:create <email> <username>` makes an account that needs no link.

With the back-office option, make the first admin: sign up in the app, turn 2FA on in Settings, Security, then run `bin/console app:user:promote <email>` in the api container.

With the auth option, set `TOTP_KEY` in `.env.prod.local` from `openssl rand -hex 32`.\
It seals the 2FA secrets: logins fail while it keeps the dev value.\
Never change it once an account has 2FA on: its secret would no longer open, nor its login.

To replace an older deploy of the same project, stop it first:

```sh
launchctl bootout gui/$(id -u)/<old label>
rm ~/Library/LaunchAgents/<old label>.plist
docker rm -f $(docker ps -aq --filter label=com.docker.compose.project=menuchef-preprod)
docker volume rm menuchef-preprod_mariadb_data
```

The new stack has the same Compose name: without the `volume rm`, it starts on the old database, and its migrations meet the old tables.\
The `volume rm` deletes the old data: dump it first if it matters.

## 8. Google sign-in

With the google option.
Once per project, with a Google account of the publisher.

1. On `https://console.cloud.google.com/`, create a project named "MenuChef".
2. On `https://console.developers.google.com/auth/branding`, fill the app's name, the support email, the home page `https://menuchef.home.tabularium.fr:8443/`, the privacy page `https://menuchef.home.tabularium.fr:8443/fr/legal/privacy` and the authorised domain.
3. On `https://console.developers.google.com/auth/audience`, choose "External", then "Publish app".
   With the address alone, Google asks for no review.
   It checks the brand only to show the app's name and logo on its page.
4. On `https://console.developers.google.com/auth/clients`, make two clients of type "Web application", so that a leaked preprod secret does not open the prod:

| Client | Authorised redirect URIs |
|---|---|
| MenuChef | `https://menuchef.home.tabularium.fr:8443/api/auth/external/google/callback` |
| MenuChef Preprod | `https://menuchef-preprod.home.tabularium.fr:8443/api/auth/external/google/callback` |
| MenuChef Preprod, for dev | `http://localhost:<HTTP_PORT>/api/auth/external/google/callback` |

   Google compares them to the letter, port included.
   "Authorised JavaScript origins" stays empty.
   The desktop and Android apps need no client of their own: they go through the site.
5. Copy each secret at once: Google shows it only when it is made.
6. Write both keys, never in the repository:

| Keys of | File |
|---|---|
| MenuChef | `.env.prod.local`, on the server |
| MenuChef Preprod | `.env.preprod.local`, on the server, and `.env.local` on the dev machine |

```sh
GOOGLE_CLIENT_ID=….apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=…
```

7. Restart the stack: the button shows once both keys are there.

In dev, open the app on `http://localhost:<HTTP_PORT>`, the port of `.env`: Google refuses plain HTTP anywhere else, `http://menuchef.test` included.
