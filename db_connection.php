<?php
function get_database_setting($name)
{
    $value = getenv($name);
    if ($value !== false) {
        return $value;
    }

    static $local_settings = null;
    if ($local_settings === null) {
        $env_file = __DIR__ . '/.env';
        if (is_file($env_file)) {
            $local_settings = parse_ini_file($env_file, false, INI_SCANNER_RAW);
            if ($local_settings === false) {
                throw new RuntimeException('Could not read the local .env configuration file.');
            }
        } else {
            $local_settings = [];
        }
    }

    return array_key_exists($name, $local_settings) ? (string)$local_settings[$name] : false;
}

function create_database_connection()
{
    $host = get_database_setting('DB_HOST');
    $port = get_database_setting('DB_PORT');
    $username = get_database_setting('DB_USER');
    $password = get_database_setting('DB_PASSWORD');
    $database = get_database_setting('DB_NAME');

    if ($host === false || $host === '') {
        $host = '127.0.0.1';
    }

    if ($port === false || $port === '') {
        $port = '3306';
    }

    if ($username === false || $password === false || $database === false || $database === '') {
        throw new RuntimeException(
            'Database configuration is incomplete. Set DB_USER, DB_PASSWORD, and DB_NAME.'
        );
    }

    if (!ctype_digit($port) || (int)$port < 1 || (int)$port > 65535) {
        throw new RuntimeException('DB_PORT must be a valid TCP port number.');
    }

    $connection = new mysqli($host, $username, $password, $database, (int)$port);

    if ($connection->connect_error) {
        throw new RuntimeException(
            'Database connection failed. Check the configured database environment variables.'
        );
    }

    if (!$connection->set_charset('utf8mb4')) {
        $connection->close();
        throw new RuntimeException('Could not set the database connection character set.');
    }

    return $connection;
}
