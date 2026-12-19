---
name: release
description: Tags, workflows, rollback and what the server does on a release.
related:
  - server.md
  - ../ci/workflow.md
---

A version is an annotated tag.
There is no `preprod` or `prod` branch.

| Tag           | Set on                                | Workflow                | Result                                       |
|---------------|---------------------------------------|-------------------------|----------------------------------------------|
| `vX.Y.Z-rc.N` | `release/X.Y.Z`, cut from `develop`   | `release-preprod.yml`   | Builds the images, preproduction deploys     |
| `vX.Y.Z`      | The commit of the last `rc`           | `release-prod.yml`      | Retags the `rc` images, production deploys   |

## Cutting a release

1. Cut `release/X.Y.Z` from `develop`.
2. Tag `vX.Y.Z-rc.1` on it and push the tag.
   `release-preprod.yml` refuses an `rc` whose commit is not on `release/X.Y.Z`.
3. Fix what preproduction shows on `release/X.Y.Z`, then tag `rc.2`, and so on.
4. Tag the commit of the last `rc` as `vX.Y.Z` and push the tag.
   `release-prod.yml` refuses a tag with no `rc` on its commit.
5. Merge `release/X.Y.Z` into `develop`.

## Images

- `release-preprod.yml` builds `frontend` and `api` once, `release` target of each `Dockerfile`, for `linux/arm64`.
  It pushes them to `ghcr.io/franck-dev-hub/menuchef/<service>` as `vX.Y.Z-rc.N` and `preprod`.
- `release-prod.yml` builds nothing: it points `vX.Y.Z` and `prod` at the `rc` manifests.
  The digest in production is the one validated in preproduction.
- Only the owner's account runs `release-prod.yml`, as a tag ruleset covers neither a manual run nor a re-run.

## Rollback

Run `release-prod` by hand from the Actions tab, with an earlier final tag as input.
`prod` goes back to that version's images, with no build.
Migrations are not reverted: restore the dump taken before the deployment if the schema must go back, see [server](server.md).

## What the server does

A launchd agent runs `docker/deploy/pull-deploy.sh` every 5 minutes.
It reads the digest of `api:<env>` on GHCR and stops there when it did not change since the last deployment, or since the last failure.
Otherwise, in this order:

1. Refuses to go on if a key of the env file is missing or still `change-me`, before touching the database or the stack.
2. Dumps the database to `~/Server/backups/menuchef-<env>/`, keeping the last 7.
   No dump is taken when no database runs.
3. Pulls the images and checks the clone out on the version tag of the image.
4. Runs `up -d`: `migrate` runs the migrations, and `api` starts once they succeed.
5. Polls `/api` through `frontend` until it answers 200.
6. Sends a Telegram message when a bot is configured.

A failed deployment is not retried until a new image comes.
To retry it once the cause is fixed, delete `~/.local/state/menuchef-<env>/failed-digest` on the server, or publish a new `rc`.
`DRY_RUN=1` prints the steps that change something instead of running them.
`DEMO=1` sends a sample of each Telegram message and deploys nothing.

## Environments

| Environment | Compose file           | Image tag | Access                                 |
|-------------|------------------------|-----------|----------------------------------------|
| Preprod     | `compose.preprod.yaml` | `preprod` | Home network and VPN, basic auth       |
| Prod        | `compose.prod.yaml`    | `prod`    | Home network and VPN                   |

- `frontend` is a Caddy that serves the Vite build on `/` and relays `/api` to the API.
  Both environments use the same image: preproduction starts Caddy with `Caddyfile.preprod`, which adds `basic_auth`.
- In production, `/api/docs` answers 404.
