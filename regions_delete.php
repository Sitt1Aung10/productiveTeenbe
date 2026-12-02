<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$id = read_id(read_json(), 'id', 'region_id', 'regionId');
if ($id === 0) {
    fail('id is required.');
}

db_conflict(static function () use ($id): void {
    $statement = db()->prepare('DELETE FROM regions WHERE id = ?');
    $statement->execute([$id]);
    if ($statement->rowCount() !== 1) {
        fail('Region not found.', 404);
    }
    respond(['id' => $id]);
});
