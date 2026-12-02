<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET', 'POST');

respond([
    'cleared' => clear_expired_bans(),
    'ban_days' => ban_days(),
]);
