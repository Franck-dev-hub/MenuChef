---
name: skeleton
description: Versions, routes, documentation and database of the API.
related:
  - ../docker/stack.md
---

`apps/api` is a Symfony 7.4 application with API Platform 5 and Doctrine ORM.
It requires PHP 8.5 and targets PostgreSQL 19.

- Every route starts with `/api`, so the front and the API share one domain without CORS.
- The OpenAPI documentation is on `/api/docs`, and as JSON on `/api/docs.jsonopenapi`.
  It exists in development and test only: in production `/api/docs` answers 404.
- `DATABASE_URL` in `apps/api/.env` points at the `database` host with the `menuchef` user and password.
  Production gets its own value from an environment variable, never from a committed file.
- `APP_SECRET` is generated per environment and set outside Git in production.
- API Platform runs stateless for now: session login will change it.
- No migration and no entity yet.
- The `api` service of the [Docker stack](../docker/stack.md) serves it: run PHP and Composer in that container, as PHP never runs on the host.
