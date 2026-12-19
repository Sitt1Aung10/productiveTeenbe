<?php
declare(strict_types=1);

require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

date_default_timezone_set('Asia/Yangon');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

header('Content-Type: application/json; charset=utf-8');

set_exception_handler(static function (Throwable $error): void {
    log_error($error);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    $payload = ['ok' => false, 'error' => 'ဆာဗာ အမှား ဖြစ်ပွားပါသည်။'];
    if (APP_DEBUG) {
        $payload['detail'] = $error->getMessage();
    }
    echo json_encode($payload, JSON_FLAGS);
    exit;
});

function log_error(Throwable $error): void
{
    $directory = __DIR__ . '/logs';
    if (!is_dir($directory)) {
        mkdir($directory, 0777, true);
    }
    $line = date('c') . ' ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine() . PHP_EOL;
    file_put_contents($directory . '/error.log', $line, FILE_APPEND);
}

function fail(string $error, int $status = 400): never
{
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $error], JSON_FLAGS);
    exit;
}

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode(['ok' => true, ...$payload], JSON_FLAGS);
    exit;
}

function request_content_type(): string
{
    return (string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
}

function request_input(): array
{
    if (stripos(request_content_type(), 'multipart/form-data') !== false) {
        return $_POST;
    }
    return read_json();
}

function uploaded_entries(string $key): array
{
    if (!isset($_FILES[$key]) || !is_array($_FILES[$key]) || !array_key_exists('error', $_FILES[$key])) {
        return [];
    }
    $file = $_FILES[$key];
    if (is_array($file['error'])) {
        $entries = [];
        $count = count($file['error']);
        for ($index = 0; $index < $count; $index++) {
            $entries[] = [
                'name' => $file['name'][$index] ?? '',
                'type' => $file['type'][$index] ?? '',
                'tmp_name' => $file['tmp_name'][$index] ?? '',
                'error' => $file['error'][$index],
                'size' => $file['size'][$index] ?? 0,
            ];
        }
        return $entries;
    }
    return [$file];
}

function public_upload_url(string $filename): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $directoryName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/teen-BE/upload.php'));
    $directoryName = rtrim($directoryName, '/');
    return ($https ? 'https' : 'http') . '://' . $host . $directoryName . '/uploads/' . $filename;
}

function store_uploaded_image(array $file): string
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        fail('ဓာတ်ပုံတင်၍ မရပါ။');
    }
    if ($error !== UPLOAD_ERR_OK) {
        fail('ဓာတ်ပုံတင်၍ မရပါ။');
    }
    if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        fail('ဓာတ်ပုံသည် ၅ MB ထက် မကြီးရပါ။');
    }

    $info = @getimagesize((string) ($file['tmp_name'] ?? ''));
    $types = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if ($info === false || !isset($types[$info[2]])) {
        fail('jpg, png, webp ဓာတ်ပုံသာ တင်နိုင်ပါသည်။');
    }

    $directory = __DIR__ . '/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        fail('ဓာတ်ပုံသိမ်းရန် ဖိုလ်ဒါ မဖွင့်နိုင်ပါ။', 500);
    }

    $name = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
    $target = $directory . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
        fail('ဓာတ်ပုံသိမ်း၍ မရပါ။', 500);
    }
    return public_upload_url($name);
}

function class_mode_from_input(array $input): string
{
    $value = strtolower(field_string($input, 'classMode'));
    if ($value === '') {
        $value = strtolower(field_string($input, 'class_mode'));
    }
    return $value === 'online' ? 'online' : 'physical';
}

function gives_certification_from_input(array $input): bool
{
    if (array_key_exists('givesCertification', $input)) {
        return field_bool($input, 'givesCertification');
    }
    return field_bool($input, 'gives_certification');
}

function http_image_urls(array $input): array
{
    $urls = [];
    $push = static function (mixed $value) use (&$urls): void {
        if (!is_string($value)) {
            return;
        }
        $value = trim($value);
        if ($value === '' || !preg_match('#^https?://#i', $value) || text_length($value) > 2048) {
            return;
        }
        if (!in_array($value, $urls, true)) {
            $urls[] = $value;
        }
    };
    if (isset($input['images']) && is_array($input['images'])) {
        foreach ($input['images'] as $image) {
            $push($image);
        }
    }
    $push($input['image'] ?? '');
    return array_slice($urls, 0, 8);
}

function replace_post_images(int $postId, array $urls): void
{
    $delete = db()->prepare('DELETE FROM post_images WHERE post_id = ?');
    $delete->execute([$postId]);
    $insert = db()->prepare('INSERT INTO post_images (post_id, url, sort_order) VALUES (?, ?, ?)');
    $order = 0;
    foreach ($urls as $url) {
        $insert->execute([$postId, $url, $order]);
        $order++;
    }
}

function attach_post_images(array $rows): array
{
    if ($rows === []) {
        return $rows;
    }
    $ids = array_map(static fn (array $row): int => (int) $row['id'], $rows);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = db()->prepare(
        "SELECT post_id, url FROM post_images WHERE post_id IN ($placeholders) ORDER BY sort_order, id"
    );
    $statement->execute($ids);
    $grouped = [];
    foreach ($statement->fetchAll() as $image) {
        $grouped[(string) $image['post_id']][] = $image['url'];
    }
    foreach ($rows as $index => $row) {
        $urls = $grouped[(string) $row['id']] ?? [];
        if ($urls === [] && !empty($row['image'])) {
            $urls = [$row['image']];
        }
        $rows[$index]['_images'] = $urls;
    }
    return $rows;
}

function provider_proof_map(): array
{
    $rows = db()->query(
        'SELECT user_id, url FROM provider_proofs ORDER BY user_id, sort_order, id'
    )->fetchAll();
    $grouped = [];
    foreach ($rows as $row) {
        $grouped[(string) $row['user_id']][] = $row['url'];
    }
    return $grouped;
}

function require_method(string ...$methods): void
{
    $current = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($current, $methods, true)) {
        fail('ဤလုပ်ဆောင်ချက်ကို ခွင့်မပြုပါ။', 405);
    }
}

function read_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    try {
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        fail('ပို့လိုက်သော အချက်အလက် မမှန်ပါ။');
    }
    if (!is_array($data)) {
        fail('ပို့လိုက်သော အချက်အလက် မမှန်ပါ။');
    }
    return $data;
}

function field_string(array $input, string $key): string
{
    $value = $input[$key] ?? '';
    if (!is_string($value) && !is_numeric($value)) {
        return '';
    }
    return trim((string) $value);
}

function field_raw(array $input, string $key): string
{
    $value = $input[$key] ?? '';
    if (!is_string($value) && !is_numeric($value)) {
        return '';
    }
    return (string) $value;
}

function field_bool(array $input, string $key): bool
{
    $value = $input[$key] ?? false;
    if (is_bool($value)) {
        return $value;
    }
    if (is_int($value) || is_float($value)) {
        return (int) $value === 1;
    }
    if (is_string($value)) {
        return in_array(strtolower($value), ['1', 'true', 'yes'], true);
    }
    return false;
}

function western_digits(string $value): string
{
    return strtr($value, [
        '၀' => '0', '၁' => '1', '၂' => '2', '၃' => '3', '၄' => '4',
        '၅' => '5', '၆' => '6', '၇' => '7', '၈' => '8', '၉' => '9',
    ]);
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function lower_text(string $value): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}

function normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function valid_email(string $email): bool
{
    return preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email) === 1;
}

function request_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($header === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $name => $value) {
            if (strcasecmp((string) $name, 'Authorization') === 0) {
                $header = (string) $value;
                break;
            }
        }
    }
    if (preg_match('/Bearer\s+(\S+)/i', $header, $match) === 1) {
        return $match[1];
    }
    return null;
}

function user_resource(array $row): array
{
    $verified = (int) ($row['verified'] ?? 0) === 1;
    $until = $row['banned_until'] ?? null;
    $banned = is_string($until) && $until !== '' && strtotime($until) > time();

    return [
        'id' => (string) $row['id'],
        'name' => $row['name'],
        'email' => $row['email'],
        'role' => $row['role'],
        'photoUri' => $row['photo_uri'] ?? null,
        'verified' => $verified,
        'bluemark' => $verified,
        'bannedUntil' => $banned ? $until : null,
        'banned_until' => $banned ? $until : null,
    ];
}

function auth_redis_connection(): ?\Redis
{
    static $connection = false;
    if ($connection instanceof \Redis) {
        return $connection;
    }
    if ($connection === null) {
        return null;
    }

    $connection = null;
    if (!class_exists(\Redis::class)) {
        return null;
    }

    try {
        $client = new \Redis();
        if (!$client->connect(REDIS_HOST, REDIS_PORT, REDIS_CONNECT_TIMEOUT)) {
            return null;
        }
        if (REDIS_PASSWORD !== '' && !$client->auth(REDIS_PASSWORD)) {
            $client->close();
            return null;
        }
        if (REDIS_DATABASE !== 0 && !$client->select(REDIS_DATABASE)) {
            $client->close();
            return null;
        }
        $connection = $client;
        return $connection;
    } catch (Throwable) {
        return null;
    }
}

function auth_token_cache_key(string $tokenHash): string
{
    return REDIS_AUTH_TOKEN_PREFIX . $tokenHash;
}

function cache_auth_token(string $tokenHash, int $userId, int $ttlSeconds): void
{
    $redis = auth_redis_connection();
    if (!$redis instanceof \Redis || $ttlSeconds <= 0) {
        return;
    }

    try {
        $redis->setex(auth_token_cache_key($tokenHash), $ttlSeconds, (string) $userId);
    } catch (Throwable) {
        // Redis failures leave the MySQL-backed token expiry path available.
    }
}

function cached_auth_user_id(string $tokenHash): ?int
{
    $redis = auth_redis_connection();
    if (!$redis instanceof \Redis) {
        return null;
    }

    try {
        $value = $redis->get(auth_token_cache_key($tokenHash));
    } catch (Throwable) {
        return null;
    }

    return is_string($value) && ctype_digit($value) ? (int) $value : null;
}

function issue_token(int $userId): string
{
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $ttlSeconds = TOKEN_TTL_SECONDS;
    $statement = db()->prepare(
        "INSERT INTO auth_tokens (user_id, token_hash, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL {$ttlSeconds} SECOND))"
    );
    $statement->execute([$userId, $tokenHash]);
    cache_auth_token($tokenHash, $userId, $ttlSeconds);
    return $token;
}

function current_user(): ?array
{
    $token = request_token();
    if ($token === null) {
        return null;
    }

    $tokenHash = hash('sha256', $token);
    $cachedUserId = cached_auth_user_id($tokenHash);
    if ($cachedUserId !== null) {
        $statement = db()->prepare(
            'SELECT id, name, email, role, photo_uri, verified, banned_until, password_hash
             FROM users WHERE id = ? LIMIT 1'
        );
        $statement->execute([$cachedUserId]);
        $user = $statement->fetch();
        if ($user !== false) {
            return $user;
        }
    }

    $statement = db()->prepare(
        'SELECT u.id, u.name, u.email, u.role, u.photo_uri, u.verified, u.banned_until, u.password_hash,
                GREATEST(TIMESTAMPDIFF(SECOND, NOW(), t.expires_at), 0) AS token_ttl_seconds
         FROM auth_tokens t
         INNER JOIN users u ON u.id = t.user_id
         WHERE t.token_hash = ? AND t.expires_at > NOW()
         LIMIT 1'
    );
    $statement->execute([$tokenHash]);
    $user = $statement->fetch();
    if ($user === false) {
        return null;
    }

    cache_auth_token($tokenHash, (int) $user['id'], (int) $user['token_ttl_seconds']);
    unset($user['token_ttl_seconds']);
    return $user;
}

function require_user(): array
{
    $user = current_user();
    if ($user === null) {
        fail('အကောင့်ဝင်ထားရန် လိုအပ်ပါသည်။', 401);
    }
    return $user;
}

function require_provider(array $user): void
{
    if ($user['role'] !== 'provider') {
        fail('ဤလုပ်ဆောင်ချက်အတွက် သင်တန်းပေးသူ အကောင့် လိုအပ်ပါသည်။', 403);
    }
}

function expire_boosts(): void
{
    $pdo = db();
    $pdo->exec("UPDATE post_upgrades SET status = 'expired' WHERE status = 'active' AND ends_at <= NOW()");
    $pdo->exec(
        'UPDATE posts
         SET featured = 0, boost_package_id = NULL, boost_ends_at = NULL
         WHERE boost_ends_at IS NOT NULL AND boost_ends_at <= NOW()'
    );
}

function boost_is_live(array $row): bool
{
    if ((int) $row['featured'] !== 1 || empty($row['boost_package_id']) || empty($row['boost_ends_at'])) {
        return false;
    }
    return strtotime((string) $row['boost_ends_at']) > time();
}

const POST_SELECT = 'SELECT p.id, p.user_id, p.title, p.description, p.category, p.image,
        p.gives_certification, p.class_mode,
        p.location, p.distance_miles, p.rating, p.review_count, p.view_count, p.share_count, p.save_count, p.price, p.currency, p.is_free,
        p.age_min, p.age_max, p.schedule, p.primary_phone, p.secondary_phone, p.featured,
        p.boost_package_id, p.boost_ends_at, p.created_at, p.region_id, p.state_id,
        u.name AS provider_name, u.verified AS provider_verified, u.banned_until AS provider_banned_until,
        r.name AS region_name, s.name AS state_name,
        pkg.rank_weight
     FROM posts p
     INNER JOIN users u ON u.id = p.user_id
     LEFT JOIN packages pkg ON pkg.id = p.boost_package_id
     LEFT JOIN regions r ON r.id = p.region_id
     LEFT JOIN states s ON s.id = p.state_id';

function fetch_posts(): array
{
    clear_expired_bans();
    expire_boosts();
    $statement = db()->query(POST_SELECT . ' ORDER BY p.created_at DESC, p.id DESC');
    return attach_post_images($statement->fetchAll());
}

function fetch_post(int $id): ?array
{
    expire_boosts();
    $statement = db()->prepare(POST_SELECT . ' WHERE p.id = ? LIMIT 1');
    $statement->execute([$id]);
    $row = $statement->fetch();
    if ($row === false) {
        return null;
    }
    return attach_post_images([$row])[0];
}

function post_resource(array $row, ?float $score = null): array
{
    $live = boost_is_live($row);
    $price = (float) $row['price'];
    $item = [
        'id' => (string) $row['id'],
        'title' => $row['title'],
        'description' => $row['description'],
        'category' => $row['category'],
        'provider' => [
            'id' => (string) $row['user_id'],
            'name' => $row['provider_name'],
            'verified' => (bool) $row['provider_verified'],
            'bluemark' => (bool) $row['provider_verified'],
            'banned' => provider_ban_active($row['provider_banned_until'] ?? null),
            'bannedUntil' => provider_ban_active($row['provider_banned_until'] ?? null) ? $row['provider_banned_until'] : null,
        ],
        'image' => ($row['_images'][0] ?? null) ?: $row['image'],
        'location' => $row['location'],
        'distanceMiles' => (float) $row['distance_miles'],
        'rating' => (float) $row['rating'],
        'reviewCount' => (int) $row['review_count'],
        'viewCount' => (int) ($row['view_count'] ?? 0),
        'shareCount' => (int) ($row['share_count'] ?? 0),
        'saveCount' => (int) ($row['save_count'] ?? 0),
        'price' => $price,
        'currency' => $row['currency'],
        'isFree' => (bool) $row['is_free'] || $price === 0.0,
        'ageMin' => (int) $row['age_min'],
        'ageMax' => (int) $row['age_max'],
        'schedule' => $row['schedule'],
        'primaryPhone' => $row['primary_phone'] ?? '',
        'secondaryPhone' => $row['secondary_phone'] ?? '',
        'givesCertification' => (int) ($row['gives_certification'] ?? 0) === 1,
        'classMode' => ($row['class_mode'] ?? 'physical') === 'online' ? 'online' : 'physical',
        'images' => array_values(array_filter($row['_images'] ?? ($row['image'] ? [$row['image']] : []), 'is_string')),
        'featured' => $live,
        'boostPackageId' => $live ? $row['boost_package_id'] : null,
        'boostEndsAt' => $live ? $row['boost_ends_at'] : null,
        'createdAt' => substr((string) $row['created_at'], 0, 10),
    ];
    if ($score !== null) {
        $item['score'] = $score;
    }
    return $item;
}

function provider_ban_active(mixed $until): bool
{
    return is_string($until) && $until !== '' && strtotime($until) > time();
}

function ban_days(): int
{
    return BAN_DAYS;
}

function clear_expired_bans(): int
{
    $statement = db()->prepare(
        'UPDATE users SET banned_until = NULL WHERE banned_until IS NOT NULL AND banned_until <= NOW()'
    );
    $statement->execute();
    return $statement->rowCount();
}

function assert_not_banned(array $user): void
{
    clear_expired_bans();
    $statement = db()->prepare('SELECT banned_until FROM users WHERE id = ? LIMIT 1');
    $statement->execute([(int) $user['id']]);
    $until = $statement->fetchColumn();
    if (provider_ban_active(is_string($until) ? $until : null)) {
        fail('ဤအကောင့်ကို ယာယီပိတ်ထားပါသည်။', 403);
    }
}

function admin_user(int $id): ?array
{
    $statement = db()->prepare(
        'SELECT id, name, email, role, photo_uri, license_image, verified, banned_until FROM users WHERE id = ? LIMIT 1'
    );
    $statement->execute([$id]);
    $row = $statement->fetch();
    return $row === false ? null : $row;
}

function admin_user_resource(array $row): array
{
    $until = $row['banned_until'] ?? null;
    $verified = (int) ($row['verified'] ?? 0) === 1;
    $banned = provider_ban_active(is_string($until) ? $until : null);

    return [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'email' => $row['email'] ?? '',
        'role' => $row['role'],
        'bluemark' => $verified,
        'verified' => $verified,
        'license_image' => $row['license_image'] ?? null,
        'proof_images' => array_values($row['proof_images'] ?? []),
        'banned' => $banned,
        'banned_until' => $banned ? $until : null,
    ];
}

function place_name(string $name): string
{
    $name = trim($name);
    if ($name === '' || text_length($name) > 120) {
        fail('နာမည်သည် စာလုံး ၁၂၀ ထက် မပိုရပါ။');
    }
    return $name;
}

function regions_with_states(): array
{
    $regions = db()->query('SELECT id, name, created_at, updated_at FROM regions ORDER BY name, id')->fetchAll();
    $states = db()->query('SELECT id, region_id, name, created_at, updated_at FROM states ORDER BY name, id')->fetchAll();
    $grouped = [];
    foreach ($states as $state) {
        $grouped[(string) $state['region_id']][] = [
            'id' => (int) $state['id'],
            'region_id' => (int) $state['region_id'],
            'name' => $state['name'],
            'created_at' => $state['created_at'],
            'updated_at' => $state['updated_at'],
        ];
    }

    return array_map(static function (array $region) use ($grouped): array {
        return [
            'id' => (int) $region['id'],
            'name' => $region['name'],
            'created_at' => $region['created_at'],
            'updated_at' => $region['updated_at'],
            'states' => $grouped[(string) $region['id']] ?? [],
        ];
    }, $regions);
}

function db_conflict(callable $action): void
{
    try {
        $action();
    } catch (PDOException $error) {
        $code = (int) ($error->errorInfo[1] ?? 0);
        if (in_array($code, [1451, 1452], true)) {
            fail('Foreign key က ပိတ်ထားပါသည်။ ဆက်စပ်နေသော မြို့နယ် သို့မဟုတ် သင်တန်းများကို အရင်ဖျက်ပါ။', 409);
        }
        if ($code === 1062) {
            fail('ဤနာမည် ရှိပြီးသားဖြစ်သည်။', 409);
        }
        throw $error;
    }
}

function read_id(array $input, string ...$keys): int
{
    foreach ($keys as $key) {
        if (!array_key_exists($key, $input) || !is_scalar($input[$key])) {
            continue;
        }
        $value = (string) $input[$key];
        if ($value !== '' && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }
    }
    return 0;
}
