---
name: layout
description: Folders, indexes and where decision records go.
related:
  - note-format.md
  - docs-check.md
---

`docs/index.md` is the entry point.

- Every folder has an `index.md`: a title, one sentence on the folder, then one entry per child.
- An entry is `- [name](name.md): Description.`, then `Open before <when>.` on the next line, indented.
- A subfolder's entry links its index: `- [name/](name/index.md): Description.`
- An index has no frontmatter and holds 12 entries at most.
  Beyond that, neighbouring entries move into a subfolder.
- A folder holds notes or subfolders, never both.

Decision records live in `docs/adr/`, one decision per file named `NNNN-<slug>.md`.
A decision record is a note: same frontmatter, one entry in `docs/adr/index.md`.
`docs/adr/` is created with its first decision record.
