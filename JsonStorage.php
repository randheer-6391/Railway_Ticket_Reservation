<?php

function json_data_dir() {
    return __DIR__ . DIRECTORY_SEPARATOR . 'data';
}

function json_data_path($fileName) {
    return json_data_dir() . DIRECTORY_SEPARATOR . $fileName;
}

function json_read($fileName, $default = []) {
    $path = json_data_path($fileName);

    if (!is_file($path)) {
        return $default;
    }

    $content = file_get_contents($path);
    if ($content === false || trim($content) === '') {
        return $default;
    }

    $decoded = json_decode($content, true);
    return is_array($decoded) ? $decoded : $default;
}

function json_write($fileName, $data) {
    $path = json_data_path($fileName);
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    if ($json === false) {
        return false;
    }

    return file_put_contents($path, $json . PHP_EOL, LOCK_EX) !== false;
}

function json_get_users() {
    return json_read('users.json');
}

function json_find_user($username) {
    $username = strtolower(trim($username));

    foreach (json_get_users() as $user) {
        if (strtolower($user['username']) === $username) {
            return $user;
        }
    }

    return null;
}

function json_verify_password($user, $password) {
    $stored = isset($user['password']) ? (string) $user['password'] : '';

    if ($stored === '') {
        return false;
    }

    return password_verify($password, $stored) || hash_equals($stored, $password);
}

function json_create_user($payload) {
    $users = json_get_users();
    $users[] = $payload;
    return json_write('users.json', $users);
}

function json_get_routes() {
    return json_read('routes.json');
}

function json_find_routes($source, $destination, $class) {
    $source = strtolower(trim($source));
    $destination = strtolower(trim($destination));
    $class = strtoupper(trim($class));

    $matches = [];

    foreach (json_get_routes() as $route) {
        $routeSource = strtolower($route['source']);
        $routeDestination = strtolower($route['destination']);
        $routeClass = strtoupper($route['class']);

        if ($routeSource !== $source || $routeDestination !== $destination) {
            continue;
        }

        if ($class !== '' && $class !== 'ALL' && $routeClass !== 'ALL' && $routeClass !== $class) {
            continue;
        }

        $matches[] = $route;
    }

    usort($matches, function ($left, $right) {
        return strcmp($left['depart_time'], $right['depart_time']);
    });

    return $matches;
}
?>
