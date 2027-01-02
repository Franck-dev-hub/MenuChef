---
name: deployment
description: "A tag builds images, the server pulls them: rc tags go to preprod, final tags to prod."
---

# Deployment

1. A tag `vX.Y.Z-rc.N` runs the CI, the main E2E tests included, then builds the images and tags them
   `:preprod`.
2. A final tag `vX.Y.Z` on the same commit promotes them to `:prod`, with no rebuild.
3. On the server, launchd runs `docker/deploy/pull-deploy.sh` every 5 minutes.

The script compares the digest of `api:prod` (or `:preprod`) with the deployed one.
On a change it backs up the database, checks out the tag, pulls, restarts and probes `/health`.\
It refuses an image whose commit has no release tag: `vX.Y.Z` in prod, an rc too in preprod.\
It also refuses a release whose `change-me` keys are not all in the secrets file.
A failed release is not retried until a new one replaces it.\
Apart from the deploy, it follows the `downloads-*` images and copies their installers into the
site: see [native-builds](native-builds.md).\
With the desktop option, the server then builds the macOS app of its tag, once per tag, and
logs the build in its state folder, `macos.log`.\
`DRY_RUN=1` prints the decision, `DEMO=1` sends sample Telegram messages.

## Server install

1. Clone the repository in `~/Server/menuchef` (`~/Server/menuchef-preprod` for the preprod).
2. Write `.env.prod.local` (`.env.preprod.local`) with `APP_SECRET`, `DATABASE_PASSWORD`,
   `DATABASE_OWNER_PASSWORD` and every `change-me` key of `.env`, then `chmod 600` it.\
   Make each database password with `openssl rand -hex 24`: it goes into a URL, and is set once, when
   the volume is created.\
   The preprod also needs `PREPROD_AUTH_USER` and `PREPROD_AUTH_HASH`, from `caddy hash-password`,
   the hash in single quotes.
3. Write `TELEGRAM_BOT_TOKEN` and `TELEGRAM_CHAT_ID` in `~/.config/menuchef-deploy/env`, in
   `600`.\
   Without them the deploy runs and sends nothing.
4. Check the agent sees the release and reaches Telegram, with nothing deployed:

   ```sh
   DEPLOY_TARGET=preprod DRY_RUN=1 bash docker/deploy/pull-deploy.sh
   DEPLOY_TARGET=preprod DEMO=1 bash docker/deploy/pull-deploy.sh
   ```

5. Copy `docker/deploy/menuchef.deploy.plist` (`menuchef-preprod.deploy.plist`) to
   `~/Library/LaunchAgents/`, `__HOME__` replaced, then load it:

   ```sh
   launchctl bootstrap gui/$(id -u) ~/Library/LaunchAgents/menuchef.deploy.plist
   ```

   `launchctl load` fails with « 5: Input/output error » over SSH: it aims at the wrong session.
6. Route the domain of the server proxy to `127.0.0.1:8093` (the `HTTP_PORT` of `.env.preprod` for
   the preprod).

## Cut a project from the Internet

During an attack, in the checkout of the stack on the server:

```sh
castor prod:isolate
castor prod:restore
```

The secrets file of the checkout says whether it cuts the prod or the preprod.\
Isolated, Caddy answers 503 to every request, with the maintenance page, and nothing reaches the api
nor the web app.\
It holds after a restart and a deploy: only `prod:restore` opens the site again.\
Both report to Telegram, and fail when the site does not answer as asked.\
Without Castor on the server: `bash docker/deploy/isolate.sh on`, then `off`.

The maintenance switch of the back office goes through the api: it cuts nothing when the api is down
or compromised.

## Database accounts

| Account | May | Used by |
|---|---|---|
| `DATABASE_USER` | Read and write rows | The api, the worker |
| `DATABASE_OWNER` | Everything on this database | The migrations, the backup |
| `root` | Everything | A shell in the container only, `mariadb` with no password |

The database sits on a network without Internet, which neither Caddy nor the web app join.

## Restore a backup

Each deploy leaves a `.sql.gz` in the backup folder of its log. In the checkout on the server:

```sh
gunzip -c <file>.sql.gz | docker exec -i menuchef-database-1 \
  sh -c 'MYSQL_PWD="$MARIADB_PASSWORD" mariadb --user="$MARIADB_USER" "$MARIADB_DATABASE"'
```

It replaces the tables of the backup and leaves those made since.

## Read the access log

In prod and preprod, Caddy writes one JSON line per request in its `caddy_data` volume: the date, the
client's address (`client_ip`), the method, the URL, the status and the duration in seconds.\
It starts a new file each day and past 50 MB, and deletes those older than 6 months.\
Headers are never written, and the secrets of a URL are replaced by `REDACTED`.\
A project that puts a secret in a URL parameter names it with `token` or `secret`, so it is masked too.

```sh
docker exec menuchef-caddy-1 tail -f /data/logs/access.log
# The addresses that sent the most requests today.
docker exec menuchef-caddy-1 cat /data/logs/access.log | jq -r .request.client_ip | sort | uniq -c | sort -rn | head
# Every request of one address, older files included.
docker exec menuchef-caddy-1 sh -c 'cd /data/logs && cat access.log && zcat *.gz' | grep '"client_ip":"203.0.113.7"'
```

The preprod's container is `menuchef-preprod-caddy-1`.

## Back office addresses

`/admin` of the back-office option and `/matomo/` of the matomo option answer only the addresses of
`ADMIN_ALLOWED_IPS`, in prod and preprod, and answer 403 to everyone while it is empty.\
The tracker, `/matomo/matomo.php` and `/matomo/matomo.js`, stays public: visits are always counted.\
Dev is never filtered.\
Caddy reads the client's address from `X-Forwarded-For`, right to left, skipping the addresses of
`CADDY_TRUSTED_PROXIES`: a client from the Internet who forges the header gains nothing.\
`CADDY_TRUSTED_PROXIES` is `private_ranges` by default, so a client of the home network counts as a
proxy too: it can claim any address, one of `ADMIN_ALLOWED_IPS` included.\
Always narrow it to the server's proxies, in `.env.prod.local` and `.env.preprod.local`:

```sh
# The Docker networks of the server, where its proxies run: never the home network.
CADDY_TRUSTED_PROXIES="192.168.96.0/20 172.16.0.0/12 127.0.0.1/8"
# The home network and the VPN.
ADMIN_ALLOWED_IPS="192.168.1.0/24 10.8.0.0/24"
```

These ranges are examples: list the Docker networks with
`docker network inspect -f '{{range .IPAM.Config}}{{.Subnet}} {{end}}' $(docker network ls -q)`.\
Too narrow, it leaves the front proxy out: every visitor then shares its address, and its limits.\
A bearer token of the desktop or Android build never opens `/admin`: the back office needs a session.

The compose files of each environment are listed in `docker/stack/<env>`, written by the base.
