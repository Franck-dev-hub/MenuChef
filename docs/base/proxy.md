---
name: proxy
description: "Caddy is the only entry: routes, extension files and dev tools on /_dev/."
---

# Proxy

Caddy listens on `HTTP_PORT`, on 127.0.0.1 in prod, behind the server's own proxy.\
It sends `/api`, `/bundles` and `/health` to the api, the rest to the web app.

- `docker/caddy/routes.d/*.caddy` are imported in every environment: `project.caddy` is yours.
- `docker/caddy/dev.d/*.caddy` are imported in dev only.
- Dev tools of the options are served on `/_dev/<tool>/`, so the stack needs one name and one host port.

A new service is declared in `docker/compose.project.yaml`, its route in `routes.d/project.caddy`.
