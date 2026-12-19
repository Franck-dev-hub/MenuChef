# MenuChef front

The MenuChef web interface, built with Vue 3, Vite, TypeScript and Vue Router.

## Commands

Node runs in the `frontend` service of the Docker stack, never on the machine.
Run each command from the repository root.

| Task                 | Command                                             |
| -------------------- | --------------------------------------------------- |
| Install the packages | `docker compose exec frontend npm ci`               |
| Check the types      | `docker compose exec frontend npm run type-check`   |
| Type-check and build | `docker compose exec frontend npm run build`        |
| Run the unit tests   | `docker compose exec frontend npm run test:unit`    |
| Lint the code        | `docker compose exec frontend npm run lint`         |
| Fix the lint errors  | `docker compose exec frontend npm run lint:fix`     |
| Check the formatting | `docker compose exec frontend npm run format:check` |
| Format the code      | `docker compose exec frontend npm run format`       |

The [Docker stack](../../docs/docker/stack.md) runs the dev server, on port 5173, and lists what it installs at start.
`castor start` starts the stack, and `castor test` and `castor lint` run these checks with the others, see the [Castor tasks](../../README.md#tasks).
`lint`, `format:check` and `test:unit` only report and fail on an error: the `lint:fix` and `format` commands make the fixes.
For the tests in watch mode, run `docker compose exec frontend npx vitest`.

## Translations

Every shown text is a key of both `src/locales/fr.json` and `src/locales/en.json`, read with `t()`.
At start, the app takes the language kept by the selector, else the first browser language it handles, English otherwise, also the fallback language.
The selector in the header, on every page, applies a language at once and keeps it in `localStorage` under `menuchef.locale`.
An unknown stored value is ignored, and without storage the choice lasts for the visit only.

- Name a key in British English `snake_case`, under its screen or `common`: `home.title`.
- Build a key at run time only from a closed list of values, as the lint cannot check it.
- Write a text holding a link or a tag with `<i18n-t>`, never `v-html`.
- `lint` refuses raw text in a template, `placeholder`, `alt`, `title` or `aria-label`, a key missing from the locale files, a translation in `v-html` and HTML in a message.
- `test:unit` fails when a key is in one locale file only.
  Component tests render in English.

## API

The front calls the API only through relative `/api/...` addresses, on its own domain.
In development, the Vite server relays every `/api` path to the address in `API_PROXY_TARGET`, `http://localhost:8000` without it.
The stack sets it to the `api` service, `http://api:8080`.
The relay keeps the front's `Host` header, so the API session cookie belongs to the front's domain, the single domain the [API skeleton](../../docs/api/skeleton.md) describes.
