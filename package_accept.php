<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$body = read_json();
$id = read_id($body, 'id', 'upgrade_id', 'upgradeId');
if ($id === 0) {
    fail('id is required.');
}

$lookup = db()->prepare(
    'SELECT id, payment_status, price_usd FROM post_upgrades WHERE id = ? LIMIT 1'
);
$lookup->execute([$id]);
$row = $lookup->fetch();
if ($row === false) {
    fail('Package upgrade not found.', 404);
}

if ($row['payment_status'] === 'preview') {
    $update = db()->prepare(
        "UPDATE post_upgrades SET payment_status = 'paid' WHERE id = ? AND payment_status = 'preview'"
    );
    $update->execute([$id]);
}

$fresh = db()->prepare(
    'SELECT id, payment_status, price_usd FROM post_upgrades WHERE id = ? LIMIT 1'
);
$fresh->execute([$id]);
$saved = $fresh->fetch();
if ($saved === false) {
    fail('Package upgrade not found.', 404);
}

respond([
    'purchase' => [
        'id' => (int) $saved['id'],
        'status' => $saved['payment_status'],
        'price_usd' => (float) $saved['price_usd'],
    ],
]);
