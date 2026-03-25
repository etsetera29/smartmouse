<?php
// ─────────────────────────────────────────────────────────────────
//  POST /api/logout.php
//  Header: Authorization: Bearer <token>
//  Deletes the current session token from the database.
// ─────────────────────────────────────────────────────────────────

require_once __DIR__ . '/_helpers.php';

require_method('POST');

$header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (preg_match('/^Bearer\s+(\S+)$/i', $header, $m)) {
    get_db()->prepare('DELETE FROM sessions WHERE token = ?')->execute([$m[1]]);
}

json_ok(['message' => 'Logged out successfully.']);
