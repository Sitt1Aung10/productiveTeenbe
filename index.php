<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');

$database = 'unavailable';
try {
    db()->query('SELECT 1');
    $database = DB_NAME;
} catch (Throwable) {
    $database = 'unavailable';
}

respond([
    'name' => 'Loop Local API',
    'php' => PHP_VERSION,
    'database' => $database,
    'endpoints' => [
        ['method' => 'POST', 'path' => 'login.php'],
        ['method' => 'POST', 'path' => 'signup.php'],
        ['method' => 'POST', 'path' => 'upload.php'],
        ['method' => 'POST', 'path' => 'post_create.php'],
        ['method' => 'POST', 'path' => 'post_update.php'],
        ['method' => 'POST', 'path' => 'post_delete.php'],
        ['method' => 'POST', 'path' => 'upgrade_package.php'],
        ['method' => 'POST', 'path' => 'package_accept.php'],
        ['method' => 'GET', 'path' => 'profile.php'],
        ['method' => 'POST', 'path' => 'profile.php'],
        ['method' => 'GET', 'path' => 'newsfeed.php'],
        ['method' => 'GET', 'path' => 'users.php'],
        ['method' => 'GET', 'path' => 'stats.php'],
        ['method' => 'GET', 'path' => 'packages.php'],
        ['method' => 'POST', 'path' => 'bluemark.php'],
        ['method' => 'GET', 'path' => 'posts.php'],
        ['method' => 'POST', 'path' => 'posts_delete.php'],
        ['method' => 'POST', 'path' => 'ban.php'],
        ['method' => 'POST', 'path' => 'unban.php'],
        ['method' => 'GET', 'path' => 'unban_expired.php'],
        ['method' => 'GET', 'path' => 'regions.php'],
        ['method' => 'POST', 'path' => 'regions.php'],
        ['method' => 'POST', 'path' => 'states.php'],
    ],
]);
