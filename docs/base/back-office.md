---
name: back-office
description: "The /admin of the back-office option: its pages, how to add one, metrics, data export."
---

# Back office

`/admin` opens to a `ROLE_ADMIN` account logged in through the app, and in prod to the addresses of
`ADMIN_ALLOWED_IPS` only: see [deployment](deployment.md#back-office-addresses).\
The account also needs 2FA on, from the app's Settings page: an admin account takes every account.\
The role is given only to an account with 2FA already on: with a password alone, a thief could turn
2FA on and get in.\
The first admin signs up, turns 2FA on, then `bin/console app:user:promote <email>` in the api
container gives the role.\
A token of the desktop or Android build never opens it.

| Page | Does |
|---|---|
| Dashboard | What to check, when there is something, counts, a chart per metric with its own span (24 hours to all time), the last changes |
| Users | A list to search, filter and sort, with its buttons on each row, a CSV export of the accounts filtered, then on each account: what admins changed on it, roles, suspension, sign-out everywhere, a reset link, 2FA off, the data export. A deletion the owner asked shows its date |
| Feature interest | With the interest option: how many accounts want each feature not built yet, page by page, read only |
| Admin log | Each change made in `/admin`, with the admin and the fields, read only |
| Security log | Failed, throttled and suspended logins, resets asked and done, read only |
| Health | Environment, PHP and Symfony versions, migrations waiting, free disk, last mail sent, maintenance, known vulnerabilities of the PHP packages by severity |
| Settings | Appearance, the maintenance switch, its message to visitors and return time |
| Search | With meilisearch: the contents of the app, by index, never the accounts |
| Search index | With meilisearch: what each index holds against the database, a rebuild |
| Messages | With messenger: the messages waiting and failed, to try again or delete |
| Analytics | With matomo: opens `/matomo/` |

- A suspended account is signed out at once and cannot log in: it is told so only after the right
  password, so the login page tells no one which emails signed up.
- "Sign out everywhere" ends every session, remember-me cookie and app token of the account.
  So does a change of its roles.
- "Sign out" beside a device ends that browser or app only.
- "Turn off 2FA" is for a lost phone and lost backup codes: the account then logs in with its
  password alone, and can turn it on again.
- An admin whose 2FA goes off, by any way, loses the role: 2FA on again first, then the role.
  A lone admin locked out runs `bin/console app:two-factor:remove <email>` in the api container, logs
  in, turns 2FA on, then runs `bin/console app:user:promote <email>`.
- A visitor who opens `/admin` gets the app's login page, an account without the rights its 403 page.
- An admin can neither suspend, delete, change the roles nor turn off the 2FA of their own account.
- The changes logged keep `hidden` in place of a password, a secret, a token, a code, a hash or a
  stamp.
- The security log keeps 90 days, then forgets: an IP is personal data.
  The admin log keeps a year, as the CNIL advises for traces.
- The maintenance switch makes the API answer 503 to visitors, which the web app shows as its
  maintenance page.
  Admins keep the app, and the login stays open so that an admin can reach the switch.
  To see that page as an admin, open the app in a private window.
- The maintenance page shows the message as typed, in one language, and the return time in the
  visitor's own time zone.
  A return time past is no longer shown, and never turns the maintenance off.
  During a deploy the API is down: the page then shows neither.

- A row opens nothing on a click: its Details, Roles and Delete buttons do.
  An account page has no back button, the sidebar leads back, and its buttons stay beside the title.
  Deleting asks to type the username.
- The sidebar folds to its icons from the logo, as in the app, and each section folds from its title.
  The browser keeps both.
- Ctrl+K, or "Go to" in the sidebar, opens a page or an account from a part of its name.
- On a phone the sidebar becomes a menu, and each row of a list a card.
- In both logs, the name of an account that exists links to its page.
- The CSV export holds the accounts of every page of the list, and the log keeps its filters.
- It holds no password hash nor secret, starts a cell that a spreadsheet would run
  (`= + - @`) with a quote, and is logged like the data export.
- Lists show 25 accounts or 50 log lines a page.
- The vulnerabilities come from Packagist's advisory database, checked against `composer.lock` once a
  day: only package names leave the server. The web app's packages are audited by CI.

## Add a page

A controller under `/admin` whose template extends `admin/layout.html.twig`, and a menu entry.\
`security.yaml` keeps every path under `/admin` to the admins.

```php
#[AsTaggedItem(priority: 50)]
final readonly class RecipesMenu implements MenuSource
{
    public function items(): iterable
    {
        yield MenuItem::page('Contents', 'Recipes', 'file-text', 'admin_recipes');
    }
}
```

- The icon is a name of `App\Admin\Icons`, any other shows a file.
- A list with a search, filters, a sort and pages: copy `LogController` and `admin-log.html.twig`,
  built on `App\Admin\Listing\EntityList`.
- A change to an entity reaches the admin log by itself.

## Alerts

A class that implements `App\Admin\Alert\AlertSource` adds a line to the "To check" block of the
dashboard, and its count beside its page in the menu.\
Health gives the migrations waiting, a disk almost full and the known vulnerabilities, messenger the
failed messages.\
The menu asks on every page, with `$fast` on: answer from a cache what is slow to know.

```php
final readonly class ReportsAlerts implements AlertSource
{
    public function alerts(bool $fast): iterable
    {
        $count = $this->reports->countOpen();
        if ($count > 0) {
            yield new Alert('Open reports', (string) $count, 'admin_reports', $count);
        }
    }
}
```

## Search indexes

With meilisearch, a class that implements `App\Admin\Search\SearchIndex` puts an index in the Search
and Search index pages: its rows, their count, and the title, text and link of a result.\
Index contents only: an account found there would escape the admin log.

## Dashboard metrics

Each chart is a class that implements `App\Admin\Metric\Metric`: a key, a label, a value per hour,
day or month, and a total.\
The base gives sign-ups, logins and failed logins.\
Logins counts the accounts that opened the app, each once per bar: `account_activity` keeps one row
per account and day, 13 months, and loses it with the account.\
A project adds its own in `src/`, and one with the key of a base metric replaces it, in its place.

```php
final readonly class Orders implements Metric
{
    use CountsByPeriod;

    public function key(): string { return 'orders'; }

    public function label(): string { return 'Orders'; }

    public function counts(?\DateTimeImmutable $since, string $unit): array
    {
        return $this->countBy($this->entityManager->createQuery('SELECT o.createdAt FROM '.Order::class.' o WHERE o.createdAt >= :since'), $since, $unit);
    }

    public function total(?\DateTimeImmutable $since): int
    {
        return (int) array_sum($this->counts($since, 'month'));
    }
}
```

## Feature interest

The interest option, off by default. Without it, the "coming soon" pages and teasers show no button.\
Two buttons, "I'm interested" and "I'm not interested", measure the demand for a feature before it is
built.\
Each account answers once per feature, wherever the question is.\
The question, with its teaser box, then goes, and a notice with an undo stays until closed.

| Where | How |
|---|---|
| A whole page | Nothing to do: a tab without a screen in `app.pages.ts` has it, under the page's `key` |
| A section, a filter | `<app-feature-teaser feature="price-filter" heading="…">What it will do</app-feature-teaser>` |
| Anywhere else | `<app-interest-poll feature="price-filter" label="Price filter" />` |

The same `feature` in several places is one feature: the back office gives its total, then each page.\
A new `feature` shows up there by itself, at its first view.

| Column | Counts |
|---|---|
| Page | The route, such as `/recipes/:id`: no language, no id |
| Views | Times the question came on screen |
| Users | Accounts that saw it at least once |
| Interested, Not interested | Accounts that gave this answer, on the page where they gave it |
| Interest rate | Interested / Users |
| Yes among answers | Interested / (Interested + Not interested): silence is left out |

- The interest option collects it, in `feature_interest`; without back-office, read
  `App\Audience\FeatureInterests::summary()`.
- It is personal data: it leaves with the account and is part of the data export.
  Name it in the privacy page, `public/i18n/legal/`: see [processing-register](processing-register.md).
- To send it elsewhere, a project provides its own service after `provideCore` in `app.config.ts`:
  `{ provide: AudienceService, useClass: MyAudience }`.

## Data export

"Export data" downloads a JSON file of what the app holds on an account, the answer to a GDPR
access request, and logs who took it.\
The auth option exports the account, its devices and its security log, back-office the days it
opened the app.\
A project adds a part for each entity that holds personal data: a class that implements
`App\Privacy\PersonalData`, with its key and its values.

```php
final readonly class NotesData implements PersonalData
{
    public function key(): string { return 'notes'; }

    public function export(User $user): array { /* the user's notes, as arrays */ }
}
```
