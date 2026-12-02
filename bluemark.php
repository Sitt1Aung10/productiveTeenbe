<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$body = read_json();
$id = read_id($body, 'user_id', 'userId', 'id');
if ($id === 0) {
    fail('user_id is required.');
}

clear_expired_bans();
$user = admin_user($id);
if ($user === null) {
    fail('User not found.', 404);
}
require_provider($user);

$action = strtolower(trim((string) ($body['action'] ?? '')));
if ($action === 'toggle') {
    $next = (int) $user['verified'] === 1 ? 0 : 1;
} elseif ($action === 'on') {
    $next = 1;
} elseif ($action === 'off') {
    $next = 0;
} elseif (array_key_exists('bluemark', $body)) {
    $value = $body['bluemark'];
    $truthy = $value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on';
    $falsy = $value === false || $value === 0 || $value === '0' || $value === 'false' || $value === 'off';
    if (!$truthy && !$falsy) {
        fail('Send action "on", "off", or "toggle".');
    }
    $next = $truthy ? 1 : 0;
} else {
    fail('Send action "on", "off", or "toggle".');
}

$statement = db()->prepare('UPDATE users SET verified = ? WHERE id = ? AND role = \'provider\'');
$statement->execute([$next, $id]);
$updated = admin_user($id);

respond(['user' => admin_user_resource($updated ?? $user)]);
