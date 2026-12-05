---
name: docs-check
description: What the docs check refuses and how to run it.
related:
  - layout.md
  - note-format.md
---

`tools/check-docs.php` reads `docs/`, `README.md` and `AGENTS.md`.
Run it from the repository root, in Docker, as PHP never runs on the host:

```bash
docker run --rm -v "$PWD":/app -w /app php:8.4-cli php tools/check-docs.php
```

It prints one `ERROR <file>: <reason>` line per fault and exits with 1, or prints `Docs OK` and exits with 0.
It refuses:

- a relative link or a `related:` path to a missing file.
- a folder without `index.md`, or a note or subfolder missing from its folder's index.
- a note without frontmatter, `name` or `description`, a `name` other than the file name, a description over 100 characters.
- an index over 12 entries, a folder with both notes and subfolders.

External links, anchors and links written as code are not checked.
The GitHub Actions workflow `docs` runs it on every push and pull request.
