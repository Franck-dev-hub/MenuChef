---
name: seed-changes
description: "Seeds the base changed after a project was created: what to copy by hand."
---

# Seed changes

An update never rewrites a seed: when the base changes one, the project copies the change itself.\
New seeds, such as migrations, arrive alone.

## interest: the poll leaves auth

The "I'm interested" buttons were part of auth: they are now the interest option, off by default.

- To keep them, add `interest` to the `options` of `.base.lock` before the update.
- Without it, the `feature_interest` table stays: drop it in a migration of the project, and take
  it out of the privacy page, `public/i18n/legal/`.

## back-office: EasyAdmin is gone

The easyadmin option is now `back-office`, with pages of its own: the update renames it by itself.

1. Rewrite the project's own EasyAdmin controllers as pages: see
   [back-office](back-office.md#add-a-page). Left as they are, they break the next step.
2. In the api container, run `composer remove easycorp/easyadmin-bundle`.
   `symfony/form` and `symfony/translation` go with it: require them again if the project uses them.
3. Check that no EasyAdmin line is left in `apps/api/config/bundles.php`.

## Caddy rules on the server

The deploy now restarts Caddy to load its new rules, but the one that brings this update still runs
the old script.\
After it, run `castor prod:isolate` then `castor prod:restore` once: Caddy restarts with the new
rules.

## Privacy: the access log

The proxy now keeps the IP and URL of each request for 6 months.\
Copy the "Access log" paragraphs of the base's `core/seed/apps/frontend/public/i18n/legal/*.json`
into the project's privacy page, before deploying this update.

## auth: interest in the features not built yet

The privacy page, `public/i18n/legal/`, says which data an account holds: add the pages where
it saw a feature not built yet and its answer, interested or not, kept to choose what to build next.

## auth: account state and 2FA

The owned code calls new members of `apps/api/src/Entity/User.php`: copy them from the base's seed
`options/auth/seed/apps/api/src/Entity/User.php`, before running the update's migrations.

- `implements EquatableInterface`, and its `isEqualTo()`: a new session stamp signs out every
  session.
- `createdAt`, set in the constructor, `lastLoginAt` and `recordLogin()`.
- `suspendedAt`, `isSuspended()`, `suspend()`, `reactivate()`.
- `sessionStamp`, set in the constructor, `getSessionStamp()`, `endSessions()`.
- `changeEmail()`: the email change sets the new address and signs out every session.
- `rename()`: the username change.
- `avatarHue`, `getAvatarHue()`, `setAvatarHue()`: the avatar colour, null for the accent.
  `Version20260105000000` adds its column.

`Version20260103000000` adds their columns and fills the accounts already there.

Before the first rc tag with this update:

- Set `TOTP_KEY` in `.env.preprod.local` and `.env.prod.local`, see [manual-steps](manual-steps.md).
- With back-office, `/admin` answers 403 until the admin turns 2FA on, in the app's Settings page.

## Legal facts

`castor new` writes the publisher, the director, the host and the contact email into
`apps/frontend/public/i18n/legal/*.json`.\
`castor base:update` asks those a project never gave and keeps them in `.base.lock`, but a seed is
never rewritten: a project made before writes them into its legal texts itself.

## back-office: dashboard activity

`Version20260106000000` adds `account_activity`, the days each account opened the app, for the
Logins chart.

## Privacy text

The base's privacy page now names the security logs, the use counts, their retention and the
deletion from Settings: copy those paragraphs from the base's
`core/seed/apps/frontend/public/i18n/legal/*.json` into the project's.

## auth: pause and deletion

The account can pause itself, or delete itself from the danger zone of Settings.
Copy into the project's `src/Entity/User.php` the `pausedAt` column and its four methods, and the
migration `Version20260107000000.php`, from the auth option's seed: `UserChecker` and the back
office call `isPaused()`.

## auth: devices, delayed deletion, inactivity

`Version20260108000000` adds `account_device`, `account_deletion` and `inactivity_notice`: copy it
from the auth option's seed into `apps/api/src/Migrations/`.\
The privacy and its register name them: copy the new paragraphs of the base's
`core/seed/apps/frontend/public/i18n/legal/*.json` into the project's.\
`app.inactive_after` in `config/packages/auth.yaml` sets when an unused account goes: 3 years.

## SEO

`apps/frontend/public/sitemap.xml` lists the public pages in each language: copy it from the base's
`core/seed/apps/frontend/public/sitemap.xml`, with the project's URL and languages.\
`apps/frontend/src/index.html` gains four `og:` tags for link previews: copy them from the base's.

## Site header

The landing's bar became `app-site-header`, shared with the sign-in pages.\
Copy the base's `landing-page.{html,ts,css}` and `landing-cards.css` into the project's, and drop
`signIn`, `signUp`, `open` and `theme` from its `public/i18n/landing/*.json`: they moved to `ui.header`.

## Accessibility page

`legal/accessibility` joins the legal pages: copy the `accessibility` text of the base's
`core/seed/apps/frontend/public/i18n/legal/*.json` into the project's, or the landing's footer
shows its key. Fill its placeholders before going live.

## Logo, colours and settings section

- The logo is now two files, `public/logo-light.svg` and `logo-dark.svg`: replace the four tesserae
  with the app's mark, and drop any rule of `project.css` that hid `.logo__svg`.
- `apps/api/public/admin-assets/project.css` carries the back office's colours: set the dark
  `--accent` of the app's `project.css` in it.
- `public/favicon.svg` had blue tiles whatever the accent: copy the base's, or keep the app's own.
- In `landing-cards.css`, `.landing__block-title` wraps: `text-align: center` replaces
  `white-space: nowrap`.
- A copy of the settings page made to add a section can go: provide `PROJECT_SETTINGS` instead, see
  [design-system](design-system.md).
- The name may hold an apostrophe: correct it in `.base.lock`, then update again.
