<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$id = read_id(read_json(), 'id', 'postId', 'post_id', 'listingId');
if ($id === 0) {
    fail('id is required.');
}

db_conflict(static function () use ($id): void {
    $statement = db()->prepare('DELETE FROM posts WHERE id = ?');
    $statement->execute([$id]);
    if ($statement->rowCount() !== 1) {
        fail('ဤသင်တန်းကို မတွေ့ရှိပါ။', 404);
    }
});

respond(['id' => $id]);
