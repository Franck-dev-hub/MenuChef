---
name: deployment
description: "A tag builds images, the server pulls them: rc tags go to preprod, final tags to prod."
---

# Deployment

1. A tag `vX.Y.Z-rc.N` runs the CI, the E2E suite included, then builds the images and tags them
   `:preprod`.
2. A final tag `vX.Y.Z` on the same commit promotes them to `:prod`, with no rebuild.
3. On the server, launchd runs `docker/deploy/pull-deploy.sh` every 5 minutes.

The script compares the digest of `api:prod` (or `:preprod`) with the deployed one.
On a change it backs up the database, checks out the tag, pulls, restarts and probes `/health`.
A failed release is not retried until a new one replaces it.\
`DRY_RUN=1` prints the decision, `DEMO=1` sends sample Telegram messages.

## Server install

1. Clone the repository in `~/Server/menuchef` (`~/Server/menuchef-preprod` for the preprod).
2. Write `.env.prod.local` with `APP_SECRET`, `POSTGRES_PASSWORD` and every `change-me` key
   of `.env`.
3. Copy `docker/deploy/menuchef.deploy.plist` to `~/Library/LaunchAgents/`, replace `__HOME__`,
   then `launchctl load` it.
4. Route the domain of the server proxy to `127.0.0.1:8093`.

The compose files of each environment are listed in `docker/stack/<env>`, written by the base.
