<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$body = read_json();
$id = read_id($body, 'user_id', 'userId', 'provider_user_id', 'providerUserId');
if ($id === 0) {
    fail('user_id is required.');
}

clear_expired_bans();
$user = admin_user($id);
if ($user === null) {
    fail('User not found.', 404);
}
require_provider($user);

$days = ban_days();
$until = (new DateTimeImmutable('now'))->modify('+' . $days . ' days')->format('Y-m-d H:i:s');
$statement = db()->prepare('UPDATE users SET banned_until = ? WHERE id = ? AND role = \'provider\'');
$statement->execute([$until, $id]);
$updated = admin_user($id);

respond([
    'ban_days' => $days,
    'user' => admin_user_resource($updated ?? $user),
]);
