<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

require_method('GET');

const PROXIMITY_MAX = 60.0;
const PROXIMITY_PER_MILE = 12.0;
const QUALITY_MAX = 50.0;
const QUALITY_FACTOR = 2.2;
const VIEW_POINTS = 3.0;
const SHARE_POINTS = 1.0;
const SAVE_POINTS = 1.0;
const REVIEW_POINTS = 1.0;
const FRESHNESS_MAX = 40.0;
const FRESHNESS_DAYS = 30.0;
const SEARCH_TITLE = 30.0;
const SEARCH_PROVIDER = 18.0;
const SEARCH_CATEGORY = 12.0;

$category = canonical_category(trim((string) ($_GET['category'] ?? 'All')));
if ($category === null) {
    fail('သင်တန်းအမျိုးအစား မမှန်ပါ။');
}
$query = trim((string) ($_GET['q'] ?? $_GET['query'] ?? ''));
$debug = (string) ($_GET['debug'] ?? '') === '1';

$ranked = rank_feed(fetch_posts(), $category, $query);

respond([
    'location' => DEFAULT_LOCATION,
    'category' => $category,
    'query' => $query,
    'featured' => array_map(static fn (array $row): array => present_post($row, $debug), $ranked['featured']),
    'feed' => array_map(static fn (array $row): array => present_post($row, $debug), $ranked['feed']),
    'count' => count($ranked['feed']),
]);

function canonical_category(string $category): ?string
{
    if ($category === '' || strcasecmp($category, 'All') === 0) {
        return 'All';
    }
    foreach (CATEGORIES as $item) {
        if (strcasecmp($item, $category) === 0) {
            return $item;
        }
    }
    return null;
}

/**
 * Nearby-class ranking for the home feed.
 *
 * Package weights live in the packages table (basic 1000, pro 2000, local-hero 3000)
 * and are added only while that upgrade is still inside its paid window.
 * Those steps are wider than the best nearby score, so a higher package stays
 * above a lower one:
 * local-hero at the top, then pro, then basic, then unpaid classes.
 *
 * Classes in the same tier are ordered by:
 * proximity (closer Yangon classes score higher, max 60),
 * quality (rating, trusted more when there are more reviews, max 50),
 * engagement (3 per view, 1 per share, 1 per save, 1 per review),
 * freshness (new posts fade to zero across 30 days, max 40),
 * search (title, then provider, then category, only to reorder matches).
 *
 * The featured row is the live upgrades, using that same order.
 * The main feed is the category and search filter, using that same order.
 */
function rank_feed(array $rows, string $category, string $query): array
{
    $featured = [];
    $feed = [];

    foreach ($rows as $row) {
        $parts = score_parts($row, $query);
        $row['_score'] = $parts['total'];
        $row['_parts'] = $parts;

        if (boost_is_live($row)) {
            $featured[] = $row;
        }
        $categoryMatches = $category === 'All' || $row['category'] === $category;
        if ($categoryMatches && matches_query($row, $query)) {
            $feed[] = $row;
        }
    }

    $byScore = static function (array $left, array $right): int {
        $score = $right['_score'] <=> $left['_score'];
        if ($score !== 0) {
            return $score;
        }
        return ((int) $right['id']) <=> ((int) $left['id']);
    };
    usort($featured, $byScore);
    usort($feed, $byScore);

    return ['featured' => $featured, 'feed' => $feed];
}

function score_parts(array $row, string $query): array
{
    $upgrade = boost_is_live($row) ? (int) ($row['rank_weight'] ?? 0) : 0;

    $distance = max(0, (float) $row['distance_miles']);
    $proximity = round(max(0, PROXIMITY_MAX - ($distance * PROXIMITY_PER_MILE)), 2);

    $rating = max(0, (float) $row['rating']);
    $reviews = max(0, (int) $row['review_count']);
    $quality = round(min(QUALITY_MAX, $rating * log(1 + $reviews) * QUALITY_FACTOR), 2);

    $views = max(0, (int) ($row['view_count'] ?? 0));
    $shares = max(0, (int) ($row['share_count'] ?? 0));
    $saves = max(0, (int) ($row['save_count'] ?? 0));
    $viewPoints = $views * VIEW_POINTS;
    $sharePoints = $shares * SHARE_POINTS;
    $savePoints = $saves * SAVE_POINTS;
    $reviewPoints = $reviews * REVIEW_POINTS;
    $engagement = round($viewPoints + $sharePoints + $savePoints + $reviewPoints, 2);

    $createdAt = strtotime((string) $row['created_at']) ?: time();
    $ageDays = max(0, (time() - $createdAt) / 86400);
    $freshness = round(max(0, FRESHNESS_MAX * (1 - min($ageDays, FRESHNESS_DAYS) / FRESHNESS_DAYS)), 2);

    $search = search_bonus($row, $query);
    $total = round($upgrade + $proximity + $quality + $engagement + $freshness + $search, 2);

    return [
        'upgrade' => $upgrade,
        'proximity' => $proximity,
        'quality' => $quality,
        'engagement' => $engagement,
        'viewPoints' => $viewPoints,
        'sharePoints' => $sharePoints,
        'savePoints' => $savePoints,
        'reviewPoints' => $reviewPoints,
        'freshness' => $freshness,
        'search' => $search,
        'total' => $total,
    ];
}

function search_bonus(array $row, string $query): float
{
    $needle = lower_text(trim($query));
    if ($needle === '') {
        return 0.0;
    }
    $label = CATEGORY_LABELS[$row['category']] ?? $row['category'];
    if (str_contains(lower_text((string) $row['title']), $needle)) {
        return SEARCH_TITLE;
    }
    if (str_contains(lower_text((string) $row['provider_name']), $needle)) {
        return SEARCH_PROVIDER;
    }
    if (
        str_contains(lower_text((string) $label), $needle)
        || str_contains(lower_text((string) $row['category']), $needle)
    ) {
        return SEARCH_CATEGORY;
    }
    return 0.0;
}

function matches_query(array $row, string $query): bool
{
    $needle = lower_text(trim($query));
    if ($needle === '') {
        return true;
    }
    $label = CATEGORY_LABELS[$row['category']] ?? $row['category'];
    $haystack = lower_text($row['title'] . ' ' . $row['provider_name'] . ' ' . $label . ' ' . $row['category']);
    return str_contains($haystack, $needle);
}

function present_post(array $row, bool $debug): array
{
    $item = post_resource($row, (float) $row['_score']);
    if ($debug) {
        $detail = $row['_parts'];
        unset($detail['total']);
        $item['scoreDetail'] = $detail;
    }
    return $item;
}
