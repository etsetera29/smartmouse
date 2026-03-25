<?php
// ─────────────────────────────────────────────────────────────────
//  POST /api/login.php
//  Body: { "username": "...", "password": "..." }
//        (username can also be the email address)
//  Returns: { "token": "...", "user": {...} }
// ─────────────────────────────────────────────────────────────────

require_once __DIR__ . '/_helpers.php';

require_method('POST');

$body     = get_body();
$login    = trim($body['username'] ?? '');
$password = $body['password']      ?? '';

if (!$login || !$password) {
    json_err('Username and password are required.');
}

// ─── Look up user ─────────────────────────────────────────────────
$db   = get_db();
$stmt = $db->prepare(
    'SELECT id, username, email, password_hash, streak
     FROM   users
     WHERE  username = ? OR email = ?'
);
$stmt->execute([$login, $login]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    json_err('Invalid username or password.', 401);
}

// ─── Generate token ───────────────────────────────────────────────
$token   = bin2hex(random_bytes(32));   // 64-char hex string
$expires = date('Y-m-d H:i:s', time() + TOKEN_TTL);

$db->prepare(
    'INSERT INTO sessions (user_id, token, expires_at, created_at)
     VALUES (?, ?, ?, NOW())'
)->execute([$user['id'], $token, $expires]);

// ─── Best score / games played ────────────────────────────────────
$stats = $db->prepare(
    'SELECT COUNT(*) AS games, MAX(score) AS best, SUM(score) AS total
     FROM   scores WHERE user_id = ?'
);
$stats->execute([$user['id']]);
$s = $stats->fetch();

json_ok([
    'token' => $token,
    'user'  => [
        'id'       => (int) $user['id'],
        'username' => $user['username'],
        'email'    => $user['email'],
        'streak'   => (int) $user['streak'],
        'games'    => (int) $s['games'],
        'best'     => (int) ($s['best'] ?? 0),
    ],
]);
