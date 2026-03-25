<?php
// ─────────────────────────────────────────────────────────────────
//  POST /api/register.php
//  Body: { "username": "...", "email": "...", "password": "..." }
//  Returns: { "message": "...", "user": {...} }
// ─────────────────────────────────────────────────────────────────

require_once __DIR__ . '/_helpers.php';

require_method('POST');

$body    = get_body();
$uname   = trim($body['username'] ?? '');
$email   = trim($body['email']    ?? '');
$password = $body['password']     ?? '';

// ─── Validation ───────────────────────────────────────────────────
if (strlen($uname) < 2 || strlen($uname) > 24) {
    json_err('Username must be 2–24 characters.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_err('Invalid email address.');
}
if (strlen($password) < 6) {
    json_err('Password must be at least 6 characters.');
}

// ─── Duplicate check ──────────────────────────────────────────────
$db   = get_db();
$stmt = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
$stmt->execute([$uname, $email]);

if ($stmt->fetch()) {
    json_err('Username or email already in use.', 409);
}

// ─── Insert ───────────────────────────────────────────────────────
$hash = password_hash($password, PASSWORD_BCRYPT);
$stmt = $db->prepare(
    'INSERT INTO users (username, email, password_hash, created_at)
     VALUES (?, ?, ?, NOW())'
);
$stmt->execute([$uname, $email, $hash]);
$user_id = (int) $db->lastInsertId();

json_ok([
    'message' => 'Account created successfully.',
    'user'    => ['id' => $user_id, 'username' => $uname, 'email' => $email],
], 201);
