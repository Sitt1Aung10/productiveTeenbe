<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');
clear_expired_bans();

$rows = db()->query(
    'SELECT id, name, email, role, photo_uri, license_image, verified, banned_until FROM users ORDER BY id'
)->fetchAll();
$proofs = provider_proof_map();
$users = array_map(static function (array $row) use ($proofs): array {
    $row['proof_images'] = $proofs[(string) $row['id']] ?? [];
    return admin_user_resource($row);
}, $rows);

respond([
    'users' => $users,
]);
