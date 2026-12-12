FROM node:24-alpine

# A user at the developer's uid and gid, so tools find a name and a home folder.
# An existing uid or gid, such as `node` at 1000, is kept.
ARG UID=1000
ARG GID=1000
RUN getent group "$GID" || addgroup -g "$GID" app; \
    getent passwd "$UID" || adduser -D -u "$UID" -G "$(getent group "$GID" | cut -d: -f1)" app

WORKDIR /app
