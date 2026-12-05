---
name: note-format
description: One idea per note, its frontmatter and its links.
related:
  - layout.md
  - docs-check.md
---

A note holds one idea, in English, in `docs/<theme>/<name>.md`.
It opens with a frontmatter:

```yaml
---
name: note-format
description: The idea in one line.
related:
  - layout.md
---
```

- `name` equals the file name, without `.md`.
- `description` is one line of 100 characters at most.
- `related:` lists the linked notes, as paths relative to the note.
  It is left out when there is none.
- A rule is written in one note only.
  The other notes link it in `related:`.
- A note cites no ticket, no date and no tracker link.
  A reader without access to the tracker must still understand it, and Git keeps the dates.
