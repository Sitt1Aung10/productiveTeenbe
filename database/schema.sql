-- Loop Local tables for the teen-classes app.
-- Demo provider password for every seeded account: loop1234

SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS loop_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE loop_local;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'provider') NOT NULL,
    photo_uri VARCHAR(2048) NULL,
    license_image VARCHAR(2048) NULL,
    verified TINYINT(1) NOT NULL DEFAULT 0,
    banned_until DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_banned_until (banned_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS regions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_regions_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS states (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    region_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_states_region_name (region_id, name),
    KEY idx_states_region_id (region_id),
    CONSTRAINT fk_states_region FOREIGN KEY (region_id) REFERENCES regions (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_auth_tokens_hash (token_hash),
    KEY idx_auth_tokens_user (user_id),
    CONSTRAINT fk_auth_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS packages (
    id VARCHAR(32) NOT NULL,
    name VARCHAR(80) NOT NULL,
    price_usd DECIMAL(10, 2) NOT NULL,
    duration_days INT UNSIGNED NOT NULL,
    description VARCHAR(255) NOT NULL,
    color CHAR(7) NOT NULL,
    rank_weight INT UNSIGNED NOT NULL,
    features JSON NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(60) NOT NULL,
    description VARCHAR(400) NOT NULL,
    category ENUM(
        'Music',
        'Sports',
        'Tech',
        'Arts',
        'Dance',
        'Languages',
        'Nursing',
        'Hospitality',
        'Business Management'
    ) NOT NULL,
    image VARCHAR(2048) NULL,
    gives_certification TINYINT(1) NOT NULL DEFAULT 0,
    class_mode ENUM('online', 'physical') NOT NULL DEFAULT 'physical',
    location VARCHAR(120) NOT NULL DEFAULT 'ရန်ကုန်မြို့',
    distance_miles DECIMAL(5, 2) NOT NULL DEFAULT 0.50,
    rating DECIMAL(3, 2) NOT NULL DEFAULT 0.00,
    review_count INT UNSIGNED NOT NULL DEFAULT 0,
    view_count INT UNSIGNED NOT NULL DEFAULT 0,
    share_count INT UNSIGNED NOT NULL DEFAULT 0,
    save_count INT UNSIGNED NOT NULL DEFAULT 0,
    price DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    currency ENUM('MMK', 'USD') NOT NULL DEFAULT 'MMK',
    is_free TINYINT(1) NOT NULL DEFAULT 0,
    age_min TINYINT UNSIGNED NOT NULL DEFAULT 13,
    age_max TINYINT UNSIGNED NOT NULL DEFAULT 19,
    schedule VARCHAR(120) NOT NULL,
    primary_phone VARCHAR(32) NULL,
    secondary_phone VARCHAR(32) NULL,
    featured TINYINT(1) NOT NULL DEFAULT 0,
    boost_package_id VARCHAR(32) NULL,
    boost_ends_at DATETIME NULL,
    region_id BIGINT UNSIGNED NULL,
    state_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_posts_user (user_id),
    KEY idx_posts_category (category),
    KEY idx_posts_featured (featured, boost_ends_at),
    KEY idx_posts_region_id (region_id),
    KEY idx_posts_state_id (state_id),
    CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_posts_package FOREIGN KEY (boost_package_id) REFERENCES packages (id) ON DELETE SET NULL,
    CONSTRAINT fk_posts_region FOREIGN KEY (region_id) REFERENCES regions (id) ON DELETE RESTRICT,
    CONSTRAINT fk_posts_state FOREIGN KEY (state_id) REFERENCES states (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_saves (
    user_id BIGINT UNSIGNED NOT NULL,
    post_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, post_id),
    KEY idx_post_saves_post (post_id),
    CONSTRAINT fk_post_saves_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_post_saves_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_engagements (
    user_id BIGINT UNSIGNED NOT NULL,
    post_id BIGINT UNSIGNED NOT NULL,
    kind ENUM('click', 'share') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, post_id, kind),
    CONSTRAINT fk_post_engagements_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_post_engagements_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    post_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment VARCHAR(1000) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_post_reviews_user_post (user_id, post_id),
    KEY idx_post_reviews_post (post_id),
    CONSTRAINT fk_post_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_post_reviews_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_images (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    post_id BIGINT UNSIGNED NOT NULL,
    url VARCHAR(2048) NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_post_images_post (post_id, sort_order),
    CONSTRAINT fk_post_images_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS provider_proofs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    url VARCHAR(2048) NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_provider_proofs_user (user_id, sort_order),
    CONSTRAINT fk_provider_proofs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_upgrades (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    post_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    package_id VARCHAR(32) NOT NULL,
    price_usd DECIMAL(10, 2) NOT NULL,
    duration_days INT UNSIGNED NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    status ENUM('active', 'expired') NOT NULL DEFAULT 'active',
    payment_status ENUM('preview', 'paid') NOT NULL DEFAULT 'preview',
    voucher_image VARCHAR(2048) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_post_upgrades_post (post_id, status),
    CONSTRAINT fk_post_upgrades_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE,
    CONSTRAINT fk_post_upgrades_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_post_upgrades_package FOREIGN KEY (package_id) REFERENCES packages (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO packages (id, name, price_usd, duration_days, description, color, rank_weight, features)
VALUES
    ('basic', 'အခြေခံ', 5.00, 3, 'ဖိဒ်အဆင့်မြှင့်တင်မှု အမှတ် +1,500', '#6C63FF', 1500, JSON_ARRAY('+1,500 ranking points', '3 days')),
    ('pro', 'ပရို', 15.00, 7, 'ဖိဒ်အဆင့်မြှင့်တင်မှု အမှတ် +4,500', '#FF8A4C', 4500, JSON_ARRAY('+4,500 ranking points', '7 days')),
    ('local-hero', 'ဒေသတွင်း အထူး', 30.00, 14, 'ဖိဒ်အဆင့်မြှင့်တင်မှု အမှတ် +9,000', '#12A889', 9000, JSON_ARRAY('+9,000 ranking points', '14 days'))
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    price_usd = VALUES(price_usd),
    duration_days = VALUES(duration_days),
    description = VALUES(description),
    color = VALUES(color),
    rank_weight = VALUES(rank_weight),
    features = VALUES(features);

INSERT IGNORE INTO users (name, email, password_hash, role, verified)
VALUES
    ('အရှေ့ပိုင်း ဘတ်စကက်ဘောကလပ်', 'basketball@loop.local', '$2y$10$TNezI.TeFvEWUasQFRW7POPe7mpZkUhK6TJ9AX29pQE6vM8j9Zt56', 'provider', 1),
    ('အသံလှိုင်း စတူဒီယို', 'studio@loop.local', '$2y$10$TNezI.TeFvEWUasQFRW7POPe7mpZkUhK6TJ9AX29pQE6vM8j9Zt56', 'provider', 1),
    ('ပစ်ဇယ် အကယ်ဒမီ', 'academy@loop.local', '$2y$10$TNezI.TeFvEWUasQFRW7POPe7mpZkUhK6TJ9AX29pQE6vM8j9Zt56', 'provider', 1),
    ('ဖန်တီးသူများနေရာ', 'makers@loop.local', '$2y$10$TNezI.TeFvEWUasQFRW7POPe7mpZkUhK6TJ9AX29pQE6vM8j9Zt56', 'provider', 0),
    ('အကလှုပ်ရှားမှု စတူဒီယို', 'dance@loop.local', '$2y$10$TNezI.TeFvEWUasQFRW7POPe7mpZkUhK6TJ9AX29pQE6vM8j9Zt56', 'provider', 1);

INSERT INTO posts (
    user_id, title, description, category, image, location, distance_miles,
    rating, review_count, price, currency, is_free, age_min, age_max, schedule, created_at
)
SELECT u.id, 'ဘတ်စကက်ဘော ကျွမ်းကျင်မှုသင်တန်း', 'ခြေလှမ်းလှုပ်ရှားမှု၊ ယုံကြည်မှုနှင့် အသင်းလိုက်ကစားနည်းများကို ပျော်ရွှင်စွာ လေ့ကျင့်ပါ။', 'Sports', 'https://images.unsplash.com/photo-1519861531473-9200262188bf?w=900', 'ရန်ကုန်မြို့', 0.80, 4.90, 42, 18000.00, 'MMK', 0, 13, 18, 'အင်္ဂါနေ့ · ညနေ ၅:၃၀', '2026-10-01 09:00:00'
FROM users u
WHERE u.email = 'basketball@loop.local'
  AND NOT EXISTS (SELECT 1 FROM posts p WHERE p.user_id = u.id AND p.title = 'ဘတ်စကက်ဘော ကျွမ်းကျင်မှုသင်တန်း');

INSERT INTO posts (
    user_id, title, description, category, image, location, distance_miles,
    rating, review_count, price, currency, is_free, age_min, age_max, schedule, created_at
)
SELECT u.id, 'ဂစ်တာအတူတီးဝိုင်း', 'နှစ်သက်ရာသီချင်းများကို သင်ယူပြီး အခြားဂီတဝါသနာရှင်များနှင့် အတူတီးခတ်ပါ။', 'Music', 'https://images.unsplash.com/photo-1510915361894-db8b60106cb1?w=900', 'ရန်ကုန်မြို့', 1.20, 4.80, 28, 8.00, 'USD', 0, 13, 19, 'ဗုဒ္ဓဟူးနေ့ · ညနေ ၄:၀၀', '2026-10-02 09:00:00'
FROM users u
WHERE u.email = 'studio@loop.local'
  AND NOT EXISTS (SELECT 1 FROM posts p WHERE p.user_id = u.id AND p.title = 'ဂစ်တာအတူတီးဝိုင်း');

INSERT INTO posts (
    user_id, title, description, category, image, location, distance_miles,
    rating, review_count, price, currency, is_free, age_min, age_max, schedule, created_at
)
SELECT u.id, 'ဖန်တီးမှု ပရိုဂရမ်ရေးဆွဲခြင်း', 'အတွေ့အကြုံမလိုဘဲ ဂိမ်းများဖန်တီးရင်း ပရိုဂရမ်ရေးသားနည်းကို သင်ယူပါ။', 'Tech', 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=900', 'ရန်ကုန်မြို့', 2.10, 4.70, 19, 25000.00, 'MMK', 0, 14, 19, 'စနေနေ့ · မနက် ၁၁:၀၀', '2026-10-03 09:00:00'
FROM users u
WHERE u.email = 'academy@loop.local'
  AND NOT EXISTS (SELECT 1 FROM posts p WHERE p.user_id = u.id AND p.title = 'ဖန်တီးမှု ပရိုဂရမ်ရေးဆွဲခြင်း');

INSERT INTO posts (
    user_id, title, description, category, image, location, distance_miles,
    rating, review_count, price, currency, is_free, age_min, age_max, schedule, created_at
)
SELECT u.id, 'ပန်းချီနှင့် လက်မှုအနုပညာ', 'အရောင်များနှင့် ပစ္စည်းအမျိုးမျိုးကို အသုံးပြုပြီး စိတ်ကူးစိတ်သန်းများကို ဖော်ထုတ်ပါ။', 'Arts', 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?w=900', 'ရန်ကုန်မြို့', 2.80, 4.90, 31, 0.00, 'MMK', 1, 13, 17, 'သောကြာနေ့ · ညနေ ၄:၃၀', '2026-10-04 09:00:00'
FROM users u
WHERE u.email = 'makers@loop.local'
  AND NOT EXISTS (SELECT 1 FROM posts p WHERE p.user_id = u.id AND p.title = 'ပန်းချီနှင့် လက်မှုအနုပညာ');

INSERT INTO posts (
    user_id, title, description, category, image, location, distance_miles,
    rating, review_count, price, currency, is_free, age_min, age_max, schedule, created_at
)
SELECT u.id, 'ခေတ်ပေါ်အက အခြေခံသင်တန်း', 'သံစဉ်နှင့် လှုပ်ရှားမှုကို လေ့လာပြီး စိတ်လှုပ်ရှားဖွယ် အကပုံစံများကို လေ့ကျင့်ပါ။', 'Dance', 'https://images.unsplash.com/photo-1504609813442-a8924e83f76e?w=900', 'ရန်ကုန်မြို့', 3.40, 4.80, 24, 20000.00, 'MMK', 0, 13, 19, 'တနင်္လာနေ့ · ညနေ ၆:၀၀', '2026-10-05 09:00:00'
FROM users u
WHERE u.email = 'dance@loop.local'
  AND NOT EXISTS (SELECT 1 FROM posts p WHERE p.user_id = u.id AND p.title = 'ခေတ်ပေါ်အက အခြေခံသင်တန်း');

INSERT INTO post_upgrades (post_id, user_id, package_id, price_usd, duration_days, starts_at, ends_at, status, payment_status)
SELECT p.id, p.user_id, 'local-hero', 30.00, 14, NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY), 'active', 'preview'
FROM posts p
INNER JOIN users u ON u.id = p.user_id
WHERE u.email = 'basketball@loop.local'
  AND p.title = 'ဘတ်စကက်ဘော ကျွမ်းကျင်မှုသင်တန်း'
  AND NOT EXISTS (SELECT 1 FROM post_upgrades x WHERE x.post_id = p.id AND x.status = 'active');

INSERT INTO post_upgrades (post_id, user_id, package_id, price_usd, duration_days, starts_at, ends_at, status, payment_status)
SELECT p.id, p.user_id, 'pro', 15.00, 7, NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY), 'active', 'preview'
FROM posts p
INNER JOIN users u ON u.id = p.user_id
WHERE u.email = 'studio@loop.local'
  AND p.title = 'ဂစ်တာအတူတီးဝိုင်း'
  AND NOT EXISTS (SELECT 1 FROM post_upgrades x WHERE x.post_id = p.id AND x.status = 'active');

UPDATE posts p
INNER JOIN users u ON u.id = p.user_id
SET p.featured = 1,
    p.boost_package_id = 'local-hero',
    p.boost_ends_at = DATE_ADD(NOW(), INTERVAL 14 DAY)
WHERE u.email = 'basketball@loop.local'
  AND p.title = 'ဘတ်စကက်ဘော ကျွမ်းကျင်မှုသင်တန်း'
  AND p.boost_package_id IS NULL;

UPDATE posts p
INNER JOIN users u ON u.id = p.user_id
SET p.featured = 1,
    p.boost_package_id = 'pro',
    p.boost_ends_at = DATE_ADD(NOW(), INTERVAL 7 DAY)
WHERE u.email = 'studio@loop.local'
  AND p.title = 'ဂစ်တာအတူတီးဝိုင်း'
  AND p.boost_package_id IS NULL;

-- states.region_id uses ON DELETE RESTRICT. Delete a region's states before the region.
-- Bans: users.banned_until. ban.php sets now + 7 days (BAN_DAYS). clear_expired_bans() clears past bans.
INSERT INTO regions (id, name) VALUES
    (1, 'ရန်ကုန်တိုင်း'),
    (2, 'မန္တလေးတိုင်း'),
    (3, 'နေပြည်တော်'),
    (4, 'ရှမ်းပြည်နယ်')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO states (id, region_id, name) VALUES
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
ON DUPLICATE KEY UPDATE name = VALUES(name), region_id = VALUES(region_id);
