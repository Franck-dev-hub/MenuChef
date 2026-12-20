---
name: menuchef
description: "Recipes, the week's menus, the shopping list and the fridge, in one place."
related:
  - ../base/design-system.md
  - ../base/frontend-structure.md
---

# MenuChef

Users write recipes with their own ingredients, pick some for the week, and get the shopping list
of what their fridge lacks.\
The target look of every screen is the [final mockup](https://claude.ai/artifact/DCBPGhDjyybmqvZpGUTe78).\
The milestones and tickets are in `.plans/`.

| Tab | Path | Mockup screens |
|---|---|---|
| Recettes | `/<lang>/recipes` | Mes recettes, détail, édition, recettes publiques |
| Semaine | `/<lang>/week` | Ma semaine |
| Courses | `/<lang>/shopping` | Liste de courses |
| Frigo | `/<lang>/fridge` | Frigo, péremption, scan |
| Quisto | `/<lang>/quisto` | Que cuisiner ? |

- The mockup's Profil tab is the base's account panel: identity, settings, language, sign out.
- The mockup's look comes through the answers of `.base.lock`: accent `#1f6b55`, titles in
  Bricolage Grotesque. Inter, its text face, is not in the base: Roboto stands in.

## Why

The phone bar takes 3 or 5 tabs: Quisto, a screen reached from the fridge in the mockup, is the fifth.

## Revisit if

- Quisto stays far off in the plan: drop it and move to 3 tabs, the week inside Recettes.
