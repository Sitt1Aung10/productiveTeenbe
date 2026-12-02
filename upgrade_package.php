<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$user = require_user();
require_provider($user);
assert_not_banned($user);

$input = read_json();
$postId = read_id($input, 'listingId', 'postId', 'id');
$packageId = field_string($input, 'packageId');
if ($packageId === '') {
    $packageId = field_string($input, 'package');
}

if ($postId === 0) {
    fail('ကြော်ငြာမြှင့်တင်ရန် သင်တန်းကို ရွေးပါ။');
}
if (!in_array($packageId, ['basic', 'pro', 'local-hero'], true)) {
    fail('ကြော်ငြာအစီအစဉ် ရွေးပါ။');
}

$voucher = field_string($input, 'voucherUrl');
if ($voucher === '') {
    $voucher = field_string($input, 'voucher_image');
}
if ($voucher === '' || !preg_match('#^https?://#i', $voucher) || text_length($voucher) > 2048) {
    fail('ငွေလွှဲဘောက်ချာ ဓာတ်ပုံကို ပူးတွဲပါ။');
}

$lookup = db()->prepare('SELECT id, user_id FROM posts WHERE id = ? LIMIT 1');
$lookup->execute([$postId]);
$owned = $lookup->fetch();
if ($owned === false) {
    fail('ဤသင်တန်းကို မတွေ့ရှိပါ။', 404);
}
if ((int) $owned['user_id'] !== (int) $user['id']) {
    fail('သင့်သင်တန်းကိုသာ မြှင့်တင်နိုင်ပါသည်။', 403);
}

$packageStatement = db()->prepare(
    'SELECT id, name, price_usd, duration_days, description, color, rank_weight, features
     FROM packages WHERE id = ? LIMIT 1'
);
$packageStatement->execute([$packageId]);
$package = $packageStatement->fetch();
if ($package === false) {
    fail('ကြော်ငြာအစီအစဉ် မတွေ့ပါ။', 404);
}

$days = (int) $package['duration_days'];
$pdo = db();
$pdo->beginTransaction();
try {
    $close = $pdo->prepare(
        "UPDATE post_upgrades
         SET status = 'expired', ends_at = NOW()
         WHERE post_id = ? AND status = 'active'"
    );
    $close->execute([$postId]);

    $insert = $pdo->prepare(
        "INSERT INTO post_upgrades (
            post_id, user_id, package_id, price_usd, duration_days,
            starts_at, ends_at, status, payment_status, voucher_image
         ) VALUES (?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL {$days} DAY), 'active', 'preview', ?)"
    );
    $insert->execute([
        $postId,
        (int) $user['id'],
        $packageId,
        $package['price_usd'],
        $days,
        $voucher,
    ]);

    $update = $pdo->prepare(
        "UPDATE posts
         SET featured = 1, boost_package_id = ?, boost_ends_at = DATE_ADD(NOW(), INTERVAL {$days} DAY)
         WHERE id = ? AND user_id = ?"
    );
    $update->execute([$packageId, $postId, (int) $user['id']]);
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $error;
}

$post = fetch_post($postId);
if ($post === null) {
    fail('မြှင့်တင်မှု မှတ်တမ်းတင်၍ မရပါ။', 500);
}

$features = json_decode((string) $package['features'], true);

respond([
    'post' => post_resource($post),
    'package' => [
        'id' => $package['id'],
        'name' => $package['name'],
        'price' => (float) $package['price_usd'],
        'durationDays' => $days,
        'description' => $package['description'],
        'color' => $package['color'],
        'features' => is_array($features) ? $features : [],
        'endsAt' => $post['boost_ends_at'],
    ],
    'payment' => [
        'status' => 'preview',
        'amountUsd' => (float) $package['price_usd'],
        'note' => 'ငွေပေးချေမှုကို မှတ်တမ်းတင်ထားပြီး အမှန်တကယ် မကောက်ခံရသေးပါ။',
    ],
]);
