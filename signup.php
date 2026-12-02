<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$input = request_input();
$name = field_string($input, 'name');
$email = normalize_email(field_string($input, 'email'));
$password = field_raw($input, 'password');
$role = field_string($input, 'role');

if (!in_array($role, ['student', 'provider'], true)) {
    fail('ကျောင်းသား သို့မဟုတ် သင်တန်းပေးသူ ကို ရွေးပါ။');
}
if ($name === '') {
    fail('အမည်ကို ဖြည့်ပါ။');
}
if (text_length($name) > 120) {
    fail('အမည်သည် စာလုံး ၁၂၀ ထက် မပိုရပါ။');
}
if (!valid_email($email)) {
    fail('မှန်ကန်သော အီးမေးလ်ကို ဖြည့်ပါ။');
}
if (strlen($password) < 6) {
    fail('စကားဝှက်သည် အနည်းဆုံး စာလုံး ၆ လုံး ရှိရပါမည်။');
}

$existing = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$existing->execute([$email]);
if ($existing->fetch() !== false) {
    fail('ဤအီးမေးလ်ဖြင့် အကောင့်ရှိပြီးသားဖြစ်သည်။', 409);
}

$licenseUrl = null;
$proofUrls = [];
if ($role === 'provider') {
    $licenseFiles = array_values(array_filter(
        uploaded_entries('license'),
        static fn (array $file): bool => (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
    ));
    if (count($licenseFiles) > 1) {
        fail('လိုင်စင်ဓာတ်ပုံ တစ်ပုံသာ တင်နိုင်ပါသည်။');
    }
    if ($licenseFiles !== []) {
        $licenseUrl = store_uploaded_image($licenseFiles[0]);
    }
    $proofFiles = array_values(array_filter(
        uploaded_entries('proofs'),
        static fn (array $file): bool => (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
    ));
    if (count($proofFiles) > 6) {
        fail('သင်တန်းဓာတ်ပုံ ၆ ပုံထက် ပိုမတင်နိုင်ပါ။');
    }
    foreach ($proofFiles as $file) {
        $proofUrls[] = store_uploaded_image($file);
    }
}

$insert = db()->prepare(
    'INSERT INTO users (name, email, password_hash, role, license_image) VALUES (?, ?, ?, ?, ?)'
);
try {
    $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $licenseUrl]);
} catch (PDOException $error) {
    if ($error->getCode() === '23000') {
        fail('ဤအီးမေးလ်ဖြင့် အကောင့်ရှိပြီးသားဖြစ်သည်။', 409);
    }
    throw $error;
}

$userId = (int) db()->lastInsertId();
if ($proofUrls !== []) {
    $proofInsert = db()->prepare('INSERT INTO provider_proofs (user_id, url, sort_order) VALUES (?, ?, ?)');
    foreach ($proofUrls as $order => $url) {
        $proofInsert->execute([$userId, $url, $order]);
    }
}
$created = db()->prepare(
    'SELECT id, name, email, role, photo_uri, verified, banned_until FROM users WHERE id = ? LIMIT 1'
);
$created->execute([$userId]);
$user = $created->fetch();
if ($user === false) {
    fail('အကောင့်ဖွင့်၍ မရပါ။', 500);
}

respond([
    'token' => issue_token($userId),
    'user' => user_resource($user),
]);
