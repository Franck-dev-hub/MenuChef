---
name: quality
description: Tests, static analysis and code style of the API, and how to run them.
related:
  - skeleton.md
  - ../docker/stack.md
---

Three tools check `apps/api`.
They run in the `api` service of the [Docker stack](../docker/stack.md), from the repository root.
`castor test` and `castor lint` run them with the other checks of the repository, see the [Castor tasks](../../README.md#tasks).

| Check           | Command                                                 | Configuration            |
|-----------------|---------------------------------------------------------|--------------------------|
| Tests           | `docker compose exec api vendor/bin/phpunit`            | `phpunit.dist.xml`       |
| Static analysis | `docker compose exec api vendor/bin/phpstan analyse`    | `phpstan.dist.neon`      |
| Code style      | `docker compose exec api vendor/bin/php-cs-fixer check` | `.php-cs-fixer.dist.php` |
| Fix the style   | `docker compose exec api vendor/bin/php-cs-fixer fix`   | `.php-cs-fixer.dist.php` |

## Tests

- PHPUnit runs in the `test` environment, even in a container started in `dev`.
- A deprecation, a notice, a warning, a risky test or any output fails the suite.
- Tests sit in two suites: `unit` in `tests/PHPUnit/Unit`, `integration` in `tests/PHPUnit/Integration`.
  Run one with `--testsuite unit`.
- `ApiDocsTest` asks for `/api/docs.jsonopenapi`: it fails when the kernel or API Platform no longer starts.
  It needs no database.

## Static analysis

- PHPStan runs at level `max` on `src/` and `tests/`, with the Symfony, Doctrine and PHPUnit extensions.
- There is no baseline and no `@phpstan-ignore`: an exclusion goes in `phpstan.dist.neon`, by error identifier.
- The Symfony extension reads the compiled container in `var/cache/dev`, built by `composer install`.

## Code style

- PHP-CS-Fixer applies `@Symfony`, `@Symfony:risky` and `declare(strict_types=1)` to every PHP file.
- `config/reference.php` is left out and ignored by Git, as Symfony rewrites it on each cache build.
