<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$id = read_id(read_json(), 'id', 'state_id', 'stateId');
if ($id === 0) {
    fail('id is required.');
}

db_conflict(static function () use ($id): void {
    $statement = db()->prepare('DELETE FROM states WHERE id = ?');
    $statement->execute([$id]);
    if ($statement->rowCount() !== 1) {
        fail('State not found.', 404);
    }
    respond(['id' => $id]);
});
