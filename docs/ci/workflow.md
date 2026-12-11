---
name: workflow
description: Jobs, triggers and commands of the ci workflow, and how to reproduce a failure.
related:
  - ../api/quality.md
  - ../documentation/docs-check.md
---

`.github/workflows/ci.yml` runs on every push to `develop` and on every pull request.
A new push to the same ref cancels the run in progress.
The `docs` workflow checks the documentation apart, see [docs-check](../documentation/docs-check.md).

| Job        | Working directory | Setup                                      | Commands                                                                        |
|------------|-------------------|--------------------------------------------|---------------------------------------------------------------------------------|
| `api`      | `apps/api`        | PHP 8.5, `composer install`                | `vendor/bin/php-cs-fixer check`, `vendor/bin/phpstan analyse`, `vendor/bin/phpunit` |
| `frontend` | `apps/frontend`   | Node 24, `npm ci`                          | `npm run lint`, `npm run format:check`, `npm run type-check`, `npm run test:unit`  |

- A job stops at its first failing command and marks the pull request as failed.
- The jobs install their tools on the GitHub runner: no Docker Compose, no Castor.
  The commands are those of the apps, see [quality](../api/quality.md) for the API.
- The Composer and npm caches are keyed on the lock files.
- The PHP action is pinned to a commit SHA, so a new release changes nothing without a review.
- The `api` job starts no database: the first test that reads one adds a Postgres service to the job.
