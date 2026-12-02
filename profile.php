<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET', 'POST');

$user = require_user();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    respond(['user' => user_resource($user)]);
}

$input = read_json();
$messages = [];

if (array_key_exists('photoUri', $input)) {
    $photo = $input['photoUri'];
    if ($photo !== null && !is_string($photo)) {
        fail('ပရိုဖိုင်ဓာတ်ပုံ မမှန်ပါ။');
    }
    if (is_string($photo) && text_length($photo) > 2048) {
        fail('ပရိုဖိုင်ဓာတ်ပုံ လင့်ခ် ရှည်လွန်းပါသည်။');
    }
    $update = db()->prepare('UPDATE users SET photo_uri = ? WHERE id = ?');
    $update->execute([$photo === '' ? null : $photo, (int) $user['id']]);
    $messages[] = 'ပရိုဖိုင်ဓာတ်ပုံ သိမ်းပြီးပါပြီ။';
}

$currentPassword = field_raw($input, 'currentPassword');
$nextPassword = field_raw($input, 'nextPassword');
$changingPassword = $currentPassword !== '' || $nextPassword !== '';

if ($changingPassword) {
    if ($currentPassword === '' || $nextPassword === '') {
        fail('စကားဝှက်အကွက်များကို ဖြည့်ပါ။');
    }
    if (!password_verify($currentPassword, (string) $user['password_hash'])) {
        fail('လက်ရှိ စကားဝှက် မမှန်ပါ။');
    }
    if (strlen($nextPassword) < 6) {
        fail('စကားဝှက်အသစ်သည် အနည်းဆုံး စာလုံး ၆ လုံး ရှိရပါမည်။');
    }
    $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $update->execute([password_hash($nextPassword, PASSWORD_DEFAULT), (int) $user['id']]);
    $messages[] = 'စကားဝှက် ပြောင်းပြီးပါပြီ။';
}

$reload = db()->prepare(
    'SELECT id, name, email, role, photo_uri, password_hash, verified, banned_until FROM users WHERE id = ? LIMIT 1'
);
$reload->execute([(int) $user['id']]);
$fresh = $reload->fetch();
if ($fresh === false) {
    fail('ပရိုဖိုင် မတွေ့ပါ။', 404);
}

respond([
    'user' => user_resource($fresh),
    'message' => $messages === [] ? 'ပြောင်းလဲမှု မရှိပါ။' : implode(' ', $messages),
]);
