<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('POST');

$user = require_user();
require_provider($user);
assert_not_banned($user);

$input = read_json();
$title = field_string($input, 'title');
$description = field_string($input, 'description');
$category = field_string($input, 'category');
$schedule = field_string($input, 'schedule');
$currency = field_string($input, 'currency');
$isFree = field_bool($input, 'isFree');
$primaryPhone = field_string($input, 'primaryPhone');
$secondaryPhone = field_string($input, 'secondaryPhone');
$imageUrls = http_image_urls($input);
$image = $imageUrls[0] ?? '';
$classMode = class_mode_from_input($input);
$givesCertification = gives_certification_from_input($input);
$location = field_string($input, 'location');

if ($title === '' || $description === '') {
    fail('သင်တန်းအမည်နှင့် ဖော်ပြချက်ကို ဖြည့်ပေးပါ။');
}
if (text_length($title) > 60) {
    fail('သင်တန်းအမည်သည် စာလုံး ၆၀ ထက် မပိုရပါ။');
}
if (text_length($description) > 400) {
    fail('ဖော်ပြချက်သည် စာလုံး ၄၀၀ ထက် မပိုရပါ။');
}
if (!in_array($category, CATEGORIES, true)) {
    fail('သင်တန်းအမျိုးအစား ရွေးပါ။');
}
if ($schedule === '' || text_length($schedule) > 120) {
    fail('သင်တန်းအချိန်နှင့် ဈေးနှုန်းကို မှန်ကန်စွာ ဖြည့်ပေးပါ။');
}
if (!in_array($currency, ['MMK', 'USD'], true)) {
    $currency = 'MMK';
}

$price = 0.0;
if (!$isFree) {
    $rawPrice = western_digits(field_string($input, 'price'));
    if (!is_numeric($rawPrice) || (float) $rawPrice <= 0) {
        fail('သင်တန်းအချိန်နှင့် ဈေးနှုန်းကို မှန်ကန်စွာ ဖြည့်ပေးပါ။');
    }
    $price = round((float) $rawPrice, 2);
}

if ($primaryPhone === '') {
    fail('ဆက်သွယ်ရန် အဓိက ဖုန်းနံပါတ် လိုအပ်ပါသည်။');
}
if (text_length($primaryPhone) > 32 || text_length($secondaryPhone) > 32) {
    fail('ဖုန်းနံပါတ် ရှည်လွန်းပါသည်။');
}

$ageMin = array_key_exists('ageMin', $input) ? (int) western_digits((string) $input['ageMin']) : 13;
$ageMax = array_key_exists('ageMax', $input) ? (int) western_digits((string) $input['ageMax']) : 19;
if ($ageMin < 1 || $ageMax > 99 || $ageMin > $ageMax) {
    fail('အသက်အရွယ်ကို မှန်ကန်စွာ ဖြည့်ပါ။');
}

if ($image === '') {
    $image = DEFAULT_CLASS_IMAGE;
}
$regionId = read_id($input, 'regionId', 'region_id');
$stateId = read_id($input, 'stateId', 'state_id');
if (($regionId > 0) !== ($stateId > 0)) {
    fail('တိုင်းဒေသနှင့် မြို့နယ် နှစ်ခုလုံး ရွေးပါ။');
}
if ($regionId > 0) {
    $place = db()->prepare(
        'SELECT s.name AS state_name, r.name AS region_name
         FROM states s
         INNER JOIN regions r ON r.id = s.region_id
         WHERE s.id = ? AND s.region_id = ?
         LIMIT 1'
    );
    $place->execute([$stateId, $regionId]);
    $placeRow = $place->fetch();
    if ($placeRow === false) {
        fail('ရွေးထားသော မြို့နယ်သည် ထိုတိုင်းဒေသတွင် မရှိပါ။');
    }
    if ($location === '') {
        $location = $placeRow['state_name'] . ' · ' . $placeRow['region_name'];
    }
}
if ($location === '' || text_length($location) > 120) {
    $location = DEFAULT_LOCATION;
}

$distance = 0.5;
if (array_key_exists('distanceMiles', $input) && is_numeric($input['distanceMiles'])) {
    $distance = max(0, round((float) $input['distanceMiles'], 2));
}

$insert = db()->prepare(
    'INSERT INTO posts (
        user_id, title, description, category, image, gives_certification, class_mode,
        location, distance_miles, rating, review_count, price, currency, is_free,
        age_min, age_max, schedule, primary_phone, secondary_phone, featured, region_id, state_id
     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)'
);
$insert->execute([
    (int) $user['id'],
    $title,
    $description,
    $category,
    $image,
    $givesCertification ? 1 : 0,
    $classMode,
    $location,
    $distance,
    $price,
    $currency,
    $isFree ? 1 : 0,
    $ageMin,
    $ageMax,
    $schedule,
    $primaryPhone,
    $secondaryPhone === '' ? null : $secondaryPhone,
    $regionId > 0 ? $regionId : null,
    $stateId > 0 ? $stateId : null,
]);

$postId = (int) db()->lastInsertId();
if ($imageUrls !== []) {
    replace_post_images($postId, $imageUrls);
}

$post = fetch_post($postId);
if ($post === null) {
    fail('သင်တန်းတင်၍ မရပါ။', 500);
}

respond(['post' => post_resource($post)]);
