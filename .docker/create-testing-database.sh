#!/usr/bin/env bash

/usr/bin/mariadb --user=root --password="$MARIADB_ROOT_PASSWORD" <<-EOSQL
    CREATE DATABASE IF NOT EXISTS testing;
    GRANT ALL PRIVILEGES ON \`testing\`.* TO '$MARIADB_USER'@'%';
    -- Parallel test processes each create their own database: testing_test_1, testing_test_2...
    GRANT ALL PRIVILEGES ON \`testing\_test\_%\`.* TO '$MARIADB_USER'@'%';
EOSQL
