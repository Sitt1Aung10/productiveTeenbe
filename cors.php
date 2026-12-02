<?php
declare(strict_types=1);

/**
 * CORS for the phone, Expo web, and the admin site.
 * bootstrap.php includes this before any other work so a preflight
 * still receives these headers.
 *
 * Open http://<this-pc-lan-ip>/teen-BE/cors.php on the phone to confirm
 * it can reach Apache. localhost on the phone is the phone itself.
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept');
header('Access-Control-Allow-Private-Network: true');
header('Access-Control-Max-Age: 86400');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$entry = $_SERVER['SCRIPT_FILENAME'] ?? '';
if ($entry !== '' && realpath($entry) === realpath(__FILE__)) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        ['ok' => true, 'cors' => true],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}
