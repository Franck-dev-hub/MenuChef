---
name: design-system
description: "Role tokens in tokens.css, the edition in project.css, components in shared/ui."
---

# Design system

- `src/styles/tokens.css` (owned) names colours by role (`--ground`, `--surface`, `--ink`,
  `--line`, `--action`, `--accent`, status colours), with a value for each theme, plus spacing,
  radii, sizes and the type scale.
- Light and dark themes switch on `data-theme` of `<html>`, set before the first paint.
- `src/styles/project.css` (yours) is this app's edition: `--accent` in both themes and the roles
  its subject needs.
  The text and title faces are launch answers: change them in `.base.lock`, then run
  `castor base:update`.
  Check each colour you add: 4.5:1 for text, 3:1 for lines and icons.
- `src/app/shared/ui/` holds the shared components; icons come from Lucide:
  `<app-icon [icon]="LucideHouse" />`, see https://lucide.dev/icons.
- The menu shows 3 or 5 pages, listed in `src/app/app.pages.ts`: a bottom bar on phones, a
  folding side menu from 56rem. A page without its screen shows "Bientôt disponible".
- The texts of À propos (legal notice, terms, privacy, cookies, FAQ, contact) are in
  `public/i18n/legal/`: fill in every "[À compléter]" before going live.
  Settings, the account and the version live in the account panel: project rows go inside
  `<app-account-panel>` in `app.html`, as `.ledger` blocks.
- Classes follow BEM to the letter: no tag selector, a state is a modifier class.
  Styles read tokens only: no raw colour in a component.
- Passwords: 16 to 100 characters, no class rule, leaked passwords refused.
- `/<lang>/_styleguide` shows every token and component, in dev builds only.
