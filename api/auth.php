<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
// Basic CORS - adjust for production
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

if ($method === 'OPTIONS') {
    exit;
}

function json($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function generate_key($length = 64) {
    return bin2hex(random_bytes($length/2));
}

if ($action === 'signup' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        json(['error' => 'Invalid email or password (min 6 chars)'], 400);
    }
    // check exists
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) json(['error' => 'Email already registered'], 409);
    
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
    $stmt->execute([$email, $hash]);
    $user_id = $pdo->lastInsertId();
    $api_key = generate_key(64);
    $stmt = $pdo->prepare('INSERT INTO api_keys (user_id, api_key) VALUES (?, ?)');
    $stmt->execute([$user_id, $api_key]);
    json(['ok' => true, 'api_key' => $api_key]);
}

if ($action === 'login' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) json(['error' => 'Invalid credentials'], 401);
    // return latest non-revoked key or create
    $stmt = $pdo->prepare('SELECT api_key FROM api_keys WHERE user_id = ? AND revoked = 0 ORDER BY created_at DESC LIMIT 1');
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch();
    if ($row) {
        json(['ok' => true, 'api_key' => $row['api_key']]);
    }
    $api_key = generate_key(64);
    $stmt = $pdo->prepare('INSERT INTO api_keys (user_id, api_key) VALUES (?, ?)');
    $stmt->execute([$user['id'], $api_key]);
    json(['ok' => true, 'api_key' => $api_key]);
}

if ($action === 'verify' && $method === 'GET') {
    $api_key = $_GET['api_key'] ?? '';
    if (!$api_key) json(['error' => 'api_key required'], 400);
    $stmt = $pdo->prepare('SELECT id, revoked, rate_limit_per_day FROM api_keys WHERE api_key = ?');
    $stmt->execute([$api_key]);
    $key = $stmt->fetch();
    if (!$key) json(['error' => 'api_key not found'], 401);
    if ($key['revoked']) json(['error' => 'api_key revoked'], 403);
    // rate limit check: count usage today
    $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM usage_logs WHERE api_key_id = ? AND DATE(created_at) = CURRENT_DATE()');
    $stmt->execute([$key['id']]);
    $cnt = $stmt->fetchColumn();
    if ($cnt >= $key['rate_limit_per_day']) {
        json(['error' => 'rate limit exceeded'], 429);
    }
    // log usage
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $endpoint = $_GET['endpoint'] ?? null;
    $stmt = $pdo->prepare('INSERT INTO usage_logs (api_key_id, endpoint, ip) VALUES (?, ?, ?)');
    $stmt->execute([$key['id'], $endpoint, $ip]);
    json(['ok' => true, 'remaining_today' => max(0, $key['rate_limit_per_day'] - $cnt - 1)]);
}

json(['error' => 'Unknown action or method'], 400);
