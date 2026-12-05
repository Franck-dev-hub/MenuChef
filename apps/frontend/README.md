# MenuChef front

The MenuChef web interface, built with Vue 3, Vite, TypeScript and Vue Router.

## Commands

Node runs in the official `node:24-alpine` image, never on the machine.
Run each command from the repository root.

| Task                 | Command                                                                                                                                                                                              |
|----------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Install the packages | `docker run --rm -v "$PWD/apps/frontend:/app" -w /app node:24-alpine npm ci`                                                                                                                         |
| Start the dev server | `docker run --rm -it -v "$PWD/apps/frontend:/app" -w /app -p 5173:5173 --add-host=host.docker.internal:host-gateway -e API_PROXY_TARGET=http://host.docker.internal:8000 node:24-alpine npm run dev` |
| Check the types      | `docker run --rm -v "$PWD/apps/frontend:/app" -w /app node:24-alpine npm run type-check`                                                                                                             |
| Type-check and build | `docker run --rm -v "$PWD/apps/frontend:/app" -w /app node:24-alpine npm run build`                                                                                                                  |

The dev server answers on http://localhost:5173.

## API

The front calls the API only through relative `/api/...` addresses, on its own domain.
In development, the Vite server relays every `/api` path to the address in `API_PROXY_TARGET`, `http://localhost:8000` without it.
The relay keeps the front's `Host` header, so the API session cookie belongs to the front's domain and no CORS setting is needed.
