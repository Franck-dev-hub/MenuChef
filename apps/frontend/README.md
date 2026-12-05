# MenuChef front

The MenuChef web interface, built with Vue 3, Vite, TypeScript and Vue Router.

## Commands

Node runs in the `frontend` service of the Docker stack, never on the machine.
Run each command from the repository root.

| Task                 | Command                                           |
|----------------------|---------------------------------------------------|
| Start the dev server | `docker compose up -d`                            |
| Install the packages | `docker compose exec frontend npm ci`             |
| Check the types      | `docker compose exec frontend npm run type-check` |
| Type-check and build | `docker compose exec frontend npm run build`      |

Each start runs `npm ci`, then the dev server, which answers on http://localhost:5173.

## API

The front calls the API only through relative `/api/...` addresses, on its own domain.
In development, the Vite server relays every `/api` path to the address in `API_PROXY_TARGET`, `http://localhost:8000` without it.
The stack sets it to the `api` service, `http://api:8080`.
The relay keeps the front's `Host` header, so the API session cookie belongs to the front's domain and no CORS setting is needed.
