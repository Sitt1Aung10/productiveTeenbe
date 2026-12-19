<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_method('POST');
$user = require_user();
$input = read_json();
$postId = read_id($input, 'postId', 'post_id');
$kind = field_string($input, 'kind');
if ($postId < 1 || !in_array($kind, ['click', 'share'], true)) {
    fail('လုပ်ဆောင်ချက် အချက်အလက် မမှန်ပါ။');
}
$pdo = db();
$exists = $pdo->prepare('SELECT id FROM posts WHERE id = ? LIMIT 1');
$exists->execute([$postId]);
if (!$exists->fetch()) fail('ဤသင်တန်းကို မတွေ့ရှိပါ။', 404);
$column = $kind === 'click' ? 'view_count' : 'share_count';
$insert = $pdo->prepare('INSERT IGNORE INTO post_engagements (user_id, post_id, kind) VALUES (?, ?, ?)');
$insert->execute([(int) $user['id'], $postId, $kind]);
if ($insert->rowCount() > 0) {
    $update = $pdo->prepare("UPDATE posts SET {$column} = {$column} + 1 WHERE id = ?");
    $update->execute([$postId]);
}
$count = $pdo->prepare('SELECT view_count, share_count FROM posts WHERE id = ?');
$count->execute([$postId]);
$row = $count->fetch();
respond(['viewCount' => (int) $row['view_count'], 'shareCount' => (int) $row['share_count']]);
