<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$user = require_user();
require_provider($user);

$id = read_id(read_json(), 'id', 'postId', 'listingId');
if ($id === 0) {
    fail('ဖျက်မည့် သင်တန်းကို ရွေးပါ။');
}

$statement = db()->prepare('SELECT id, user_id, title FROM posts WHERE id = ? LIMIT 1');
$statement->execute([$id]);
$post = $statement->fetch();
if ($post === false) {
    fail('ဤသင်တန်းကို မတွေ့ရှိပါ။', 404);
}
if ((int) $post['user_id'] !== (int) $user['id']) {
    fail('ဤသင်တန်းကို ဖျက်ခွင့် မရှိပါ။', 403);
}

$delete = db()->prepare('DELETE FROM posts WHERE id = ? AND user_id = ?');
$delete->execute([$id, (int) $user['id']]);
if ($delete->rowCount() !== 1) {
    fail('သင်တန်းဖျက်၍ မရပါ။', 500);
}

respond([
    'deletedId' => (string) $id,
    'title' => $post['title'],
]);
