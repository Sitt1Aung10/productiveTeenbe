<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
$user = require_user();
$pdo = db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $statement = $pdo->prepare('SELECT post_id FROM post_saves WHERE user_id = ? ORDER BY created_at DESC');
    $statement->execute([(int) $user['id']]);
    respond(['postIds' => array_map('strval', array_column($statement->fetchAll(), 'post_id'))]);
}
require_method('POST');
$input = read_json();
$postId = read_id($input, 'postId', 'post_id');
if ($postId < 1 || !array_key_exists('saved', $input) || !is_bool($input['saved'])) {
    fail('သိမ်းဆည်းမှု အချက်အလက် မမှန်ပါ။');
}
$exists = $pdo->prepare('SELECT id FROM posts WHERE id = ? LIMIT 1');
$exists->execute([$postId]);
if (!$exists->fetch()) fail('ဤသင်တန်းကို မတွေ့ရှိပါ။', 404);
$pdo->beginTransaction();
try {
    if ($input['saved']) {
        $change = $pdo->prepare('INSERT IGNORE INTO post_saves (user_id, post_id) VALUES (?, ?)');
        $change->execute([(int) $user['id'], $postId]);
        if ($change->rowCount() > 0) $pdo->prepare('UPDATE posts SET save_count = save_count + 1 WHERE id = ?')->execute([$postId]);
    } else {
        $change = $pdo->prepare('DELETE FROM post_saves WHERE user_id = ? AND post_id = ?');
        $change->execute([(int) $user['id'], $postId]);
        if ($change->rowCount() > 0) $pdo->prepare('UPDATE posts SET save_count = GREATEST(save_count - 1, 0) WHERE id = ?')->execute([$postId]);
    }
    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}
$count = $pdo->prepare('SELECT save_count FROM posts WHERE id = ?');
$count->execute([$postId]);
respond(['saved' => $input['saved'], 'saveCount' => (int) $count->fetchColumn()]);
