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
  `public/logo-light.svg` and `logo-dark.svg` (yours) are the app's mark on each theme. The back
  office shows the dark one, and takes its colours from
  `apps/api/public/admin-assets/project.css` (yours): repeat a dark `--accent` there.
  Check each colour you add: 4.5:1 for text, 3:1 for lines and icons.
- `src/app/shared/ui/` holds the shared components; icons come from Lucide:
  `<app-icon [icon]="LucideHouse" />`, see https://lucide.dev/icons.
- The menu shows 3 or 5 pages, listed in `src/app/app.pages.ts`: a bottom bar on phones, a
  folding side menu from 56rem. A page without its screen shows "Bientôt disponible".
- The texts of À propos (legal notice, terms, privacy, cookies, FAQ, contact) are in
  `public/i18n/legal/`: fill in every "[To complete" and "[À compléter" before going live.
  While one is left, a banner on every page of the app and of the back office names the texts, the
  rc build notes each one, and the release to prod fails on them, see
  `.github/scripts/legal-placeholders.sh`.
  The publisher, the director, the host and the contact email are asked by `castor new`, and by
  `castor base:update` for a project made before.
  À propos shows the version, and its links as cards: help first, then the legal texts.
  Settings and the account live in the account panel: project rows go inside
  `<app-account-panel>` in `app.html`, as `.ledger` blocks.
- A settings section of the app's own goes between Appearance and the account: a component holding
  an `<app-settings-section>`, given to `PROJECT_SETTINGS` in `src/app/app.config.ts`.
- Classes follow BEM to the letter: no tag selector, a state is a modifier class.
  Styles read tokens only: no raw colour in a component.
- Passwords: 16 to 100 characters, no class rule, leaked passwords refused.
- `/<lang>/_styleguide` shows every token and component, in dev builds only.
