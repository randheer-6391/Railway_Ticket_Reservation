<?php

function load_env_file($path) {
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || $line[0] === '#') {
            continue;
        }

        $parts = explode('=', $line, 2);
        if (count($parts) !== 2) {
            continue;
        }

        $key = trim($parts[0]);
        $value = trim($parts[1]);

        if ($key === '') {
            continue;
        }

        $value = trim($value, "\"'");

        if (getenv($key) === false || getenv($key) === '') {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

function read_env($key, $default = null) {
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }

    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }

    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }

    return $default;
}

load_env_file(__DIR__ . DIRECTORY_SEPARATOR . '.env.vercel');
load_env_file(__DIR__ . DIRECTORY_SEPARATOR . '.env.local');

// Use deployment env vars on Vercel, with local defaults for XAMPP/dev.
$servername = read_env('MYSQLHOST', read_env('DB_HOST', 'localhost'));
$username = read_env('MYSQLUSER', read_env('DB_USER', 'root'));
$password = read_env('MYSQLPASSWORD', read_env('DB_PASSWORD', ''));
$dbname = read_env('MYSQLDATABASE', read_env('DB_NAME', 'traindb'));
$port = (int) read_env('MYSQLPORT', read_env('DB_PORT', 3306));

$conn = @new mysqli($servername, $username, $password, $dbname, $port);

if ($conn->connect_error) {
    http_response_code(500);
    die('Database connection failed. Check your Vercel environment variables.');
}

$conn->set_charset('utf8mb4');
?>
