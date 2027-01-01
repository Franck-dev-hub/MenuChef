---
name: seed-changes
description: "Seeds the base changed after a project was created: what to copy by hand."
---

# Seed changes

An update never rewrites a seed: when the base changes one, the project copies the change itself.\
New seeds, such as migrations, arrive alone.

## playwright: the main browser tests

`castor ci` runs only the browser tests tagged `@main`, and fails over 2 minutes.\
Tag the few the app cannot live without: `test('…', { tag: '@main' }, async …)`.\
In `AGENTS.md`, `castor ci` replaces `castor ci:all`.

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

Before the first rc tag with this update:

- Set `TOTP_KEY` in `.env.preprod.local` and `.env.prod.local`, see [manual-steps](manual-steps.md).
- With back-office, `/admin` answers 403 until the admin turns 2FA on, in the app's Settings page.

## Legal facts

`castor new` writes the publisher, the director, the host and the contact email into
`apps/frontend/public/i18n/legal/*.json`.\
`castor base:update` asks those a project never gave and keeps them in `.base.lock`, but a seed is
never rewritten: a project made before writes them into its legal texts itself.

## back-office: dashboard activity

The option adds `account_activity`, the days each account opened the app, for the
Logins chart.

## Privacy text

The base's privacy page now names the security logs, the use counts, their retention and the
deletion from Settings: copy those paragraphs from the base's
`core/seed/apps/frontend/public/i18n/legal/*.json` into the project's.

## auth: pause and deletion

The account can pause itself, or delete itself from the danger zone of Settings.
Copy into the project's `src/Entity/User.php` the `pausedAt` column and its four methods, from the
auth option's seed: `UserChecker` and the back office call `isPaused()`.

## auth: devices, delayed deletion, inactivity

The option adds `account_device`, `account_deletion` and `inactivity_notice`.\
The privacy and its register name them: copy the new paragraphs of the base's
`core/seed/apps/frontend/public/i18n/legal/*.json` into the project's.\
`app.paused_after` in `config/packages/auth.yaml` sets when an unused account is paused, 2 years, and
`app.deleted_after` when it goes, 10 years: say both in the project's privacy page.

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

## Page frame

In `apps/frontend/src/app/app.css`, `.shell__main` takes its sides from `var(--page-gutter)`: replace
its `--space-4` and `--space-8` sides, and drop any width or side padding a page of the app sets.

## auth: the email is confirmed at sign-up

Sign-up mails a link, and the login refuses the account until it is confirmed.

1. Copy into `apps/api/src/Entity/User.php`, from the auth option's seed, the `emailVerifiedAt`
   column and its three methods, before running the update's migrations: the owned code calls them.
2. Call `verifyEmail()` wherever the project itself does `new User()`, fixtures and tests included:
   such an account could not log in, and would be deleted 7 days later.
3. A test of the project that signs up then expects a session breaks: sign-up now answers 204 and
   opens nothing. Confirm through the mailed link, or log in with a verified account.
4. Set a real `MAILER_DSN` on the server before deploying: at `null://null`, sign-up is refused.
5. Copy the "never confirmed" sentence of the base's
   `core/seed/apps/frontend/public/i18n/legal/*.json` into the project's privacy page.

Apps installed before this update still sign up: they open signed out, without saying a link left.

## auth: external logins, and accounts without a password

1. The option adds `external_login`: `User` does not change.
2. An account may now have an empty password: code of the project that asks for the password itself
   calls `IdentityCheck::refusal()` instead, which takes a mailed code from those accounts.
3. A test of the project that compares the whole answer of `/api/auth/me` finds `hasPassword` in it.
4. The `main` firewall now loads accounts with the `logins` provider: a project that copied
   `security.yaml` copies it again.

## google: sign in with Google

Add `google` to the `options` of `.base.lock`, update, then follow
[manual-steps](manual-steps.md#8-google-sign-in).\
The legal texts are a seed, so an existing project keeps its own: copy into its
`public/i18n/legal/*.json` every paragraph that names Google from the base's
`options/google/seed/apps/frontend/public/i18n/legal/*.json`, before setting the keys.\
Apps installed before this update show no Google button until they update.

## Landing: a structure to fill

The base's landing is now a title beside a preview of the app, sections on alternate sides and a menu
of the platforms.\
Nothing to do: a project keeps its own landing. To take the new one, copy
`apps/frontend/src/app/features/landing/`, `public/i18n/landing/`, `public/images/landing/` and
`tools/section-pictures/` from the base's `core/seed/`, with the `--brand-*` colours of its
`project.css`, then write its texts, its preview and its drawings.

## Environment toolbar

The banner of dev and preprod is now a strip on the left, with a toolbar behind its corner.\
Run `castor up` once after the update: the api container then sees the git folder, and the toolbar
the branch.

## Logger silent in tests

`config/packages/logger.yaml` silences the logger in the test environment, or mutation testing would
not start. A project that did it in its own `services.yaml` can remove it there.

## phpMyAdmin replaces pgAdmin

1. In `.base.lock`, replace `pgadmin` by `phpmyadmin` in the `options`, before the update.
2. In the root `.env`, replace `PGADMIN_VERSION` by `PHPMYADMIN_VERSION=5.2`.

It opens at `/_dev/phpmyadmin/` and reads MariaDB only.

## auth: the account's language

The account keeps its language, for its mails and its next logins.
Copy into `apps/api/src/Entity/User.php` the `language` column, `getLanguage()` and `setLanguage()`, from the auth option's seed, before running the update's migrations: the owned code calls them.
The privacy page names it among the account's data: copy the "For an account" sentence of the base's `core/seed/apps/frontend/public/i18n/legal/*.json` into the project's `public/i18n/legal/*.json`.
