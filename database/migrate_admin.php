<?php
declare(strict_types=1);

/**
 * Adds admin columns and region/state tables to the existing loop_local database.
 * Safe to run more than once.
 *   php database/migrate_admin.php
 */

require_once __DIR__ . '/../config.php';

$pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

function has_column(PDO $pdo, string $table, string $column): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $statement->execute([DB_NAME, $table, $column]);
    return (int) $statement->fetchColumn() > 0;
}

function has_index(PDO $pdo, string $table, string $index): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $statement->execute([DB_NAME, $table, $index]);
    return (int) $statement->fetchColumn() > 0;
}

function has_constraint(PDO $pdo, string $table, string $name): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?'
    );
    $statement->execute([DB_NAME, $table, $name]);
    return (int) $statement->fetchColumn() > 0;
}

if (!has_column($pdo, 'users', 'banned_until')) {
    $pdo->exec('ALTER TABLE users ADD COLUMN banned_until DATETIME NULL');
}
if (!has_index($pdo, 'users', 'idx_users_banned_until')) {
    $pdo->exec('ALTER TABLE users ADD INDEX idx_users_banned_until (banned_until)');
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS regions (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(120) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_regions_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS states (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        region_id BIGINT UNSIGNED NOT NULL,
        name VARCHAR(120) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_states_region_name (region_id, name),
        KEY idx_states_region_id (region_id),
        CONSTRAINT fk_states_region FOREIGN KEY (region_id) REFERENCES regions (id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

if (!has_column($pdo, 'posts', 'region_id')) {
    $pdo->exec('ALTER TABLE posts ADD COLUMN region_id BIGINT UNSIGNED NULL');
}
if (!has_column($pdo, 'posts', 'state_id')) {
    $pdo->exec('ALTER TABLE posts ADD COLUMN state_id BIGINT UNSIGNED NULL');
}
if (!has_index($pdo, 'posts', 'idx_posts_region_id')) {
    $pdo->exec('ALTER TABLE posts ADD INDEX idx_posts_region_id (region_id)');
}
if (!has_index($pdo, 'posts', 'idx_posts_state_id')) {
    $pdo->exec('ALTER TABLE posts ADD INDEX idx_posts_state_id (state_id)');
}
if (!has_constraint($pdo, 'posts', 'fk_posts_region')) {
    $pdo->exec('ALTER TABLE posts ADD CONSTRAINT fk_posts_region FOREIGN KEY (region_id) REFERENCES regions (id) ON DELETE RESTRICT');
}
if (!has_constraint($pdo, 'posts', 'fk_posts_state')) {
    $pdo->exec('ALTER TABLE posts ADD CONSTRAINT fk_posts_state FOREIGN KEY (state_id) REFERENCES states (id) ON DELETE RESTRICT');
}

$pdo->exec(
    "INSERT INTO regions (id, name) VALUES
        (1, 'ရန်ကုန်တိုင်း'),
        (2, 'မန္တလေးတိုင်း'),
        (3, 'နေပြည်တော်'),
        (4, 'ရှမ်းပြည်နယ်')
     ON DUPLICATE KEY UPDATE name = VALUES(name)"
);

$pdo->exec(
    "INSERT INTO states (id, region_id, name) VALUES
        (1, 1, 'ကမာရွတ်'),
        (2, 1, 'ဗဟန်း'),
        (3, 1, 'စမ်းချောင်း'),
        (4, 1, 'လှိုင်'),
        (5, 1, 'အင်းစိန်'),
        (6, 2, 'ချမ်းအေးသာစံ'),
        (7, 2, 'မဟာအောင်မြေ'),
        (8, 2, 'အမရပူရ'),
        (9, 3, 'ဇမ္ဗူသီရိ'),
        (10, 3, 'ဥတ္တရသီရိ'),
        (11, 3, 'ဒက္ခိဏသီရိ'),
        (12, 4, 'တောင်ကြီး'),
        (13, 4, 'လားရှိုး'),
        (14, 4, 'ကလော')
     ON DUPLICATE KEY UPDATE name = VALUES(name), region_id = VALUES(region_id)"
);

if (!has_column($pdo, 'users', 'license_image')) {
    $pdo->exec('ALTER TABLE users ADD COLUMN license_image VARCHAR(2048) NULL AFTER photo_uri');
}

$imageType = $pdo->prepare(
    'SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?'
);
$imageType->execute([DB_NAME, 'posts', 'image']);
if ((int) $imageType->fetchColumn() < 2048) {
    $pdo->exec('ALTER TABLE posts MODIFY image VARCHAR(2048) NULL');
}

if (!has_column($pdo, 'posts', 'gives_certification')) {
    $pdo->exec('ALTER TABLE posts ADD COLUMN gives_certification TINYINT(1) NOT NULL DEFAULT 0 AFTER image');
}
if (!has_column($pdo, 'posts', 'class_mode')) {
    $pdo->exec("ALTER TABLE posts ADD COLUMN class_mode ENUM('online', 'physical') NOT NULL DEFAULT 'physical' AFTER gives_certification");
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS post_images (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        post_id BIGINT UNSIGNED NOT NULL,
        url VARCHAR(2048) NOT NULL,
        sort_order INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (id),
        KEY idx_post_images_post (post_id, sort_order),
        CONSTRAINT fk_post_images_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS provider_proofs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id BIGINT UNSIGNED NOT NULL,
        url VARCHAR(2048) NOT NULL,
        sort_order INT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_provider_proofs_user (user_id, sort_order),
        CONSTRAINT fk_provider_proofs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

if (!has_column($pdo, 'post_upgrades', 'voucher_image')) {
    $pdo->exec('ALTER TABLE post_upgrades ADD COLUMN voucher_image VARCHAR(2048) NULL AFTER payment_status');
}

echo "loop_local admin tables are ready\n";
