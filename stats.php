<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');
clear_expired_bans();

$pdo = db();
$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$activeUsers = (int) $pdo->query(
    'SELECT COUNT(*) FROM users WHERE banned_until IS NULL OR banned_until <= NOW()'
)->fetchColumn();
$totalPosts = (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
$bannedPosts = (int) $pdo->query(
    'SELECT COUNT(*)
     FROM posts p
     INNER JOIN users u ON u.id = p.user_id
     WHERE u.banned_until IS NOT NULL AND u.banned_until > NOW()'
)->fetchColumn();
$money = $pdo->query(
    "SELECT
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN price_usd ELSE 0 END), 0) AS paid_usd,
        COALESCE(SUM(CASE WHEN payment_status = 'preview' THEN price_usd ELSE 0 END), 0) AS pending_usd
     FROM post_upgrades"
)->fetch();

respond([
    'stats' => [
        'totalUsers' => $totalUsers,
        'activeUsers' => $activeUsers,
        'totalPosts' => $totalPosts,
        'upgradedPackagesUsd' => round((float) ($money['paid_usd'] ?? 0), 2),
        'pendingPackagesUsd' => round((float) ($money['pending_usd'] ?? 0), 2),
        'bannedPosts' => $bannedPosts,
        'currency' => 'USD',
    ],
]);
