<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');
clear_expired_bans();

$rows = db()->query(
    "SELECT pu.id, pu.user_id, pu.created_at, pu.payment_status, pu.voucher_image,
            u.name AS user_name, u.role, u.verified, u.banned_until,
            pkg.name AS package_name
     FROM post_upgrades pu
     INNER JOIN users u ON u.id = pu.user_id
     INNER JOIN packages pkg ON pkg.id = pu.package_id
     WHERE pu.payment_status = 'preview'
     ORDER BY pu.created_at DESC, pu.id DESC"
)->fetchAll();

$purchases = array_map(static function (array $row): array {
    $until = $row['banned_until'] ?? null;
    $banned = provider_ban_active(is_string($until) ? $until : null);
    return [
        'id' => (int) $row['id'],
        'user_id' => (int) $row['user_id'],
        'user_name' => $row['user_name'],
        'role' => $row['role'],
        'package_name' => $row['package_name'],
        'status' => $row['payment_status'],
        'voucher_image' => $row['voucher_image'] !== null && $row['voucher_image'] !== '' ? $row['voucher_image'] : null,
        'bluemark' => (int) $row['verified'] === 1,
        'banned' => $banned,
        'banned_until' => $banned ? $until : null,
        'created_at' => $row['created_at'],
    ];
}, $rows);

respond(['purchases' => $purchases]);
