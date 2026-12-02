<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');

$posts = array_map(static function (array $row): array {
    $until = $row['provider_banned_until'] ?? null;
    $banned = provider_ban_active(is_string($until) ? $until : null);
    return [
        'id' => (int) $row['id'],
        'title' => $row['title'],
        'description' => $row['description'],
        'provider_user_id' => (int) $row['user_id'],
        'provider_name' => $row['provider_name'],
        'bluemark' => (int) $row['provider_verified'] === 1,
        'banned' => $banned,
        'banned_until' => $banned ? $until : null,
        'region_id' => $row['region_id'] !== null ? (int) $row['region_id'] : null,
        'region_name' => $row['region_name'],
        'state_id' => $row['state_id'] !== null ? (int) $row['state_id'] : null,
        'state_name' => $row['state_name'],
        'location' => $row['location'],
        'gives_certification' => (int) ($row['gives_certification'] ?? 0) === 1,
        'class_mode' => ($row['class_mode'] ?? 'physical') === 'online' ? 'online' : 'physical',
        'image' => $row['image'],
        'images' => array_values($row['_images'] ?? []),
        'created_at' => $row['created_at'],
    ];
}, fetch_posts());

respond(['posts' => $posts]);
