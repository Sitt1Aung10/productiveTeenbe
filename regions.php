<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET') {
    respond(['regions' => regions_with_states()]);
}

require_method('POST');
$name = place_name(field_string(read_json(), 'name'));

db_conflict(static function () use ($name): void {
    $statement = db()->prepare('INSERT INTO regions (name) VALUES (?)');
    $statement->execute([$name]);
    respond([
        'region' => [
            'id' => (int) db()->lastInsertId(),
            'name' => $name,
            'states' => [],
        ],
    ], 201);
});
