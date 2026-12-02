<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$body = read_json();
$regionId = read_id($body, 'region_id', 'regionId');
$name = place_name(field_string($body, 'name'));
if ($regionId === 0) {
    fail('region_id is required.');
}

$region = db()->prepare('SELECT id FROM regions WHERE id = ? LIMIT 1');
$region->execute([$regionId]);
if ($region->fetch() === false) {
    fail('Region not found.', 404);
}

db_conflict(static function () use ($regionId, $name): void {
    $statement = db()->prepare('INSERT INTO states (region_id, name) VALUES (?, ?)');
    $statement->execute([$regionId, $name]);
    respond([
        'state' => [
            'id' => (int) db()->lastInsertId(),
            'region_id' => $regionId,
            'name' => $name,
        ],
    ], 201);
});
