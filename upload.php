<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$user = require_user();
require_provider($user);
assert_not_banned($user);

$files = uploaded_entries('image');
if ($files === []) {
    $files = uploaded_entries('images');
}

$present = array_values(array_filter(
    $files,
    static fn (array $file): bool => (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
));
if ($present === []) {
    fail('ဓာတ်ပုံတင်၍ မရပါ။');
}
if (count($present) > 8) {
    fail('ဓာတ်ပုံ ၈ ပုံထက် ပိုမတင်နိုင်ပါ။');
}

$urls = [];
foreach ($present as $file) {
    $urls[] = store_uploaded_image($file);
}

respond([
    'url' => $urls[0],
    'image' => $urls[0],
    'urls' => $urls,
]);
