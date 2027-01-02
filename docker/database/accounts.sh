# shellcheck shell=bash
# Sourced once by the MariaDB image, on an empty volume, which made the owner of the tables from MARIADB_USER.
# This file must stay without the execute bit: run on its own, it would not know docker_process_sql.
_name=${MARIADB_DATABASE//_/\\_}
_password=$(docker_sql_escape_string_literal "$DATABASE_PASSWORD")

docker_process_sql <<EOSQL
CREATE USER '${DATABASE_USER}'@'%' IDENTIFIED BY '${_password}';
GRANT SELECT, INSERT, UPDATE, DELETE ON \`${_name}\`.* TO '${DATABASE_USER}'@'%';
EOSQL

# Dev only: the tests have databases of their own, the owner makes them.
if [[ -n "${DATABASE_FOR_TESTS:-}" ]]; then
    docker_process_sql <<EOSQL
GRANT ALL ON \`${_name}\\_test%\`.* TO '${MARIADB_USER}'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON \`${_name}\\_test%\`.* TO '${DATABASE_USER}'@'%';
EOSQL
fi

# Last, since the statements above use its password: from now on root needs a shell in the container.
docker_process_sql <<< "ALTER USER root@localhost IDENTIFIED VIA unix_socket;"
unset _name _password
