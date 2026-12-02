<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$user = require_user();
require_provider($user);

$input = read_json();
$id = read_id($input, 'id', 'postId', 'listingId');
$schedule = field_string($input, 'schedule');
$primaryPhone = field_string($input, 'primaryPhone');
$secondaryPhone = field_string($input, 'secondaryPhone');

if ($id === 0) {
    fail('ပြင်မည့် သင်တန်းကို ရွေးပါ။');
}
if ($schedule === '' || text_length($schedule) > 120) {
    fail('သင်တန်းအချိန်ကို မှန်ကန်စွာ ဖြည့်ပေးပါ။');
}
if ($primaryPhone === '') {
    fail('ဆက်သွယ်ရန် အဓိက ဖုန်းနံပါတ် လိုအပ်ပါသည်။');
}
if (text_length($primaryPhone) > 32 || text_length($secondaryPhone) > 32) {
    fail('ဖုန်းနံပါတ် ရှည်လွန်းပါသည်။');
}

$statement = db()->prepare('SELECT id, user_id FROM posts WHERE id = ? LIMIT 1');
$statement->execute([$id]);
$post = $statement->fetch();
if ($post === false) {
    fail('ဤသင်တန်းကို မတွေ့ရှိပါ။', 404);
}
if ((int) $post['user_id'] !== (int) $user['id']) {
    fail('ဤသင်တန်းကို ပြင်ခွင့် မရှိပါ။', 403);
}

$assignments = ['schedule = ?', 'primary_phone = ?', 'secondary_phone = ?'];
$values = [
    $schedule,
    $primaryPhone,
    $secondaryPhone === '' ? null : $secondaryPhone,
];
if (array_key_exists('givesCertification', $input) || array_key_exists('gives_certification', $input)) {
    $assignments[] = 'gives_certification = ?';
    $values[] = gives_certification_from_input($input) ? 1 : 0;
}
if (array_key_exists('classMode', $input) || array_key_exists('class_mode', $input)) {
    $assignments[] = 'class_mode = ?';
    $values[] = class_mode_from_input($input);
}
$values[] = $id;
$values[] = (int) $user['id'];
$update = db()->prepare(
    'UPDATE posts SET ' . implode(', ', $assignments) . ' WHERE id = ? AND user_id = ?'
);
$update->execute($values);

$fresh = fetch_post($id);
if ($fresh === null) {
    fail('သင်တန်းပြင်၍ မရပါ။', 500);
}

respond(['post' => post_resource($fresh)]);
