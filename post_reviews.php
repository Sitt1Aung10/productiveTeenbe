<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
$user = require_user();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $postId = (int) ($_GET['postId'] ?? 0);
} elseif ($method === 'POST') {
    $input = read_json();
    $postId = read_id($input, 'postId', 'post_id');
} else {
    fail('ဤလုပ်ဆောင်ချက်ကို ခွင့်မပြုပါ။', 405);
}
if ($postId < 1) fail('သင်တန်းကို ရွေးပါ။');
$post = $pdo->prepare('SELECT id FROM posts WHERE id = ? LIMIT 1');
$post->execute([$postId]);
if (!$post->fetch()) fail('ဤသင်တန်းကို မတွေ့ရှိပါ။', 404);

if ($method === 'POST') {
    $rating = (int) ($input['rating'] ?? 0);
    $comment = trim((string) ($input['comment'] ?? ''));
    if ($rating < 1 || $rating > 5 || mb_strlen($comment) > 1000) fail('သုံးသပ်ချက်ကို မှန်ကန်စွာ ဖြည့်ပါ။');
    $save = $pdo->prepare(
        'INSERT INTO post_reviews (user_id, post_id, rating, comment) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), updated_at = CURRENT_TIMESTAMP'
    );
    $save->execute([(int) $user['id'], $postId, $rating, $comment]);
    $sync = $pdo->prepare('UPDATE posts SET rating = (SELECT AVG(rating) FROM post_reviews WHERE post_id = ?), review_count = (SELECT COUNT(*) FROM post_reviews WHERE post_id = ?) WHERE id = ?');
    $sync->execute([$postId, $postId, $postId]);
}

$summary = $pdo->prepare('SELECT COALESCE(AVG(rating), 0) AS rating, COUNT(*) AS review_count, COALESCE(SUM(rating), 0) AS total_stars FROM post_reviews WHERE post_id = ?');
$summary->execute([$postId]);
$stats = $summary->fetch();
$viewer = $pdo->prepare('SELECT rating, comment FROM post_reviews WHERE post_id = ? AND user_id = ? LIMIT 1');
$viewer->execute([$postId, (int) $user['id']]);
$review = $viewer->fetch();
$list = $pdo->prepare('SELECT r.rating, r.comment, r.created_at, u.name FROM post_reviews r INNER JOIN users u ON u.id = r.user_id WHERE r.post_id = ? ORDER BY r.created_at DESC');
$list->execute([$postId]);
respond([
    'rating' => round((float) $stats['rating'], 2),
    'reviewCount' => (int) $stats['review_count'],
    'totalStars' => (int) $stats['total_stars'],
    'viewerReview' => $review ? ['rating' => (int) $review['rating'], 'comment' => $review['comment']] : null,
    'reviews' => array_map(static fn (array $row): array => [
        'rating' => (int) $row['rating'],
        'comment' => $row['comment'],
        'createdAt' => $row['created_at'],
        'user' => ['name' => $row['name']],
    ], $list->fetchAll()),
]);
