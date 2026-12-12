---
name: server
description: Installing a preproduction or production server and the steps done once by hand.
related:
  - release.md
---

Preproduction and production each run as a Compose stack on the same machine, next to other projects.
Their project names, `menuchef-preprod` and `menuchef-prod`, and the absence of any published port keep them apart.

## Done once by hand

- Create a ruleset on the tags `v*`, so only the owner can push them.
- After the first `rc`, set the `frontend` and `api` packages on GHCR to public: the server reads the registry without an account.
- In Cloudflare, create one tunnel per environment and its domain, with the public hostname pointing at `http://frontend:80`.
  Keep each tunnel token.
- Generate the preproduction password hash with `caddy hash-password`.

## Installing a server

1. Clone the repository to `~/Server/menuchef` for production, or `~/Server/menuchef-preprod` for preproduction.
2. Copy `.env.prod.example` or `.env.preprod.example` to `.env.prod.local` or `.env.preprod.local` in that clone, and replace every `change-me`.
   - `APP_SECRET` is a long random string.
   - `POSTGRES_PASSWORD` uses letters and digits only, as it goes into `DATABASE_URL`.
   - `TUNNEL_TOKEN` is the token of the environment's tunnel.
   - `BASIC_AUTH_USER` and `BASIC_AUTH_HASH`, preproduction only: the hash goes in single quotes.
   - `TELEGRAM_BOT_TOKEN` and `TELEGRAM_CHAT_ID` are optional.

   Then `chmod 600` the file, as it holds the secrets.
3. Copy `docker/deploy/fr.menuchef.deploy.plist` to `~/Library/LaunchAgents/fr.menuchef.deploy.<env>.plist`.
   For preproduction, change the label to `fr.menuchef.deploy.preprod`, `MENUCHEF_ENV` to `preprod` and the folder to `menuchef-preprod`.
4. Load it with `launchctl load ~/Library/LaunchAgents/fr.menuchef.deploy.<env>.plist`.

The `.local` env files are ignored by Git.
The agent runs at load, then every 5 minutes: the first `rc` or final tag deploys by itself.

## Logs and restore

- The log is `~/Library/Logs/menuchef-<env>-deploy.log`.
- A deployment that fails before `up -d` leaves the running stack as it was.
- A dump is `~/Server/backups/menuchef-<env>/menuchef-<env>-<date>.sql.gz`.
  It holds no `DROP`: to restore it, gunzip it into `psql` on an emptied database, in `database`.
  The restore is not scripted.
