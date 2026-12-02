<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$input = read_json();
$email = normalize_email(field_string($input, 'email'));
$password = field_raw($input, 'password');

if ($email === '' || $password === '') {
    fail('အီးမေးလ်နှင့် စကားဝှက်ကို ဖြည့်ပါ။');
}

$statement = db()->prepare(
    'SELECT id, name, email, password_hash, role, photo_uri, verified, banned_until
     FROM users WHERE email = ? LIMIT 1'
);
$statement->execute([$email]);
$user = $statement->fetch();

if ($user === false || !password_verify($password, (string) $user['password_hash'])) {
    fail('အီးမေးလ် သို့မဟုတ် စကားဝှက် မမှန်ပါ။', 401);
}

respond([
    'token' => issue_token((int) $user['id']),
    'user' => user_resource($user),
]);
