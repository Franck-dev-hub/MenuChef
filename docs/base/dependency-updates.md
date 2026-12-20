---
name: dependency-updates
description: "Renovate's weekly pull requests, and the commands that show what a lock file update changes."
related:
  - dev-commands.md
---

# Dependency updates

## Renovate

Renovate opens its pull requests on Monday before 9:00, one per ecosystem, after 3 days of release
age.\
A security fix opens at once. GitHub merges a non-major update once the required checks pass. A
major one waits for a review.\
`renovate-notify.yml` sends each one to Telegram, if the repository has the `TELEGRAM_BOT_TOKEN`
and `TELEGRAM_CHAT_ID` secrets.\
A merged update reaches the preprod with the next rc tag only.

## Commands

Each app has a command that shows what a lock file update changes.\
Paste its output in the changed packages section, at the bottom of the pull request description.

### API

composer-diff prints Markdown tables.\
The container has no git, so the base lock goes in the gitignored `apps/api/composer.lock.base`.

```sh
git show HEAD:apps/api/composer.lock > apps/api/composer.lock.base
castor backend:composer update
castor backend:composer diff --base composer.lock.base
rm apps/api/composer.lock.base
```

### Frontend

pnpm has no diff command: compare the direct dependencies before and after, in a code block.

```sh
before=$(castor frontend:pnpm list --depth 0 --lockfile-only)
castor frontend:pnpm update
diff <(echo "$before") <(castor frontend:pnpm list --depth 0 --lockfile-only)
```
