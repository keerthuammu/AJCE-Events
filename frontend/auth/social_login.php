<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$idToken = (string) ($payload['idToken'] ?? '');
$provider = strtolower(trim((string) ($payload['provider'] ?? '')));

$firebaseUser = verify_firebase_id_token($idToken);
if ($firebaseUser === null) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sign-in session expired. Try Google / Microsoft again.']);
    exit;
}

$email = $firebaseUser['email'];
$name = $firebaseUser['name'] !== '' ? $firebaseUser['name'] : (string) ($payload['name'] ?? '');
$firebaseProvider = strtolower((string) ($firebaseUser['provider'] ?? ''));
if ($provider === '' && str_contains($firebaseProvider, 'microsoft')) {
    $provider = 'microsoft';
} elseif ($provider === '' && str_contains($firebaseProvider, 'google')) {
    $provider = 'google';
}

$result = attempt_social_login($email, $name, $provider);
if (!$result['ok']) {
    http_response_code(400);
}
echo json_encode([
    'ok' => !empty($result['ok']),
    'error' => $result['error'] ?? null,
    'redirect' => isset($result['redirect']) ? url($result['redirect']) : null,
]);
