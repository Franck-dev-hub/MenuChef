---
name: base-updates
description: "Which files the base owns, which belong to the project, and how updates land."
---

# Base updates

`.base.lock` holds the base version, the launch answers, the owned files and the seeds written.\
`castor lint:owned` fails on an owned file edited or deleted by hand, in the CI too.

| Kind | Written | Edit it? |
|---|---|---|
| Owned, listed in `.base.lock` | On every update | Never: the next update overwrites it |
| Seeded, listed in `seeded` | Once, at creation or when the base adds it | Yes, rename or delete it too |
| Extension | Once, empty | Yes: the hook for project changes |

Extension files: `docker/compose.project.yaml`, `docker/caddy/routes.d/project.caddy`,
`docker/caddy/dev.d/project.caddy`, `.castor/project/`, `src/styles/project.css`.

- `castor base:update --tag=vX.Y.Z` rewrites the owned files from that tag, on a branch, then
  shows the diff to review.
- An option turned on in the `options` of `.base.lock` gets its files, packages and `.env` keys
  on the next update.
- `castor base:upgrade` aligns framework constraints and the `*_VERSION` keys of `.env` on the base.

A change needed in an owned file goes to the base, then comes back by an update.
