# The build context is the repository root, which holds docker/caddy/.

# Static files only: built on the runner's own platform, without emulation.
FROM --platform=$BUILDPLATFORM node:24-alpine AS build

WORKDIR /app

COPY apps/frontend/package.json apps/frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY apps/frontend/ ./
RUN npm run build

FROM caddy:2.11.9-alpine AS release

COPY docker/caddy/ /etc/caddy/
COPY --from=build /app/dist /srv

# Last, so the development stack, which builds no target, gets this stage.
FROM node:24-alpine AS dev

# A user at the developer's uid and gid, for a name and a home: `node` at 1000 is kept.
ARG UID=1000
ARG GID=1000
RUN getent group "$GID" || addgroup -g "$GID" app; \
    getent passwd "$UID" || adduser -D -u "$UID" -G "$(getent group "$GID" | cut -d: -f1)" app

WORKDIR /app
