<?php
// ─────────────────────────────────────────────────────────────────
//  AcadCode — Shared API Helpers
//  Every api/*.php file includes this first.
// ─────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../config.php';

// ─── CORS ─────────────────────────────────────────────────────────
// Allow requests from any origin (adjust to your domain in production)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Pre-flight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ─── Response helpers ─────────────────────────────────────────────
function json_ok(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function json_err(string $message, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

// ─── Method guard ─────────────────────────────────────────────────
function require_method(string $method): void {
    if ($_SERVER['REQUEST_METHOD'] !== strtoupper($method)) {
        json_err('Method not allowed.', 405);
    }
}

// ─── Body parser ──────────────────────────────────────────────────
function get_body(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

// ─── Token auth ───────────────────────────────────────────────────
// Returns the user row if the Bearer token is valid, else sends 401.
function require_auth(): array {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+(\S+)$/i', $header, $m)) {
        json_err('Missing or malformed Authorization header.', 401);
    }
    $token = $m[1];
    $db    = get_db();

    $stmt = $db->prepare(
        'SELECT s.user_id, s.expires_at, u.username, u.email
         FROM   sessions s
         JOIN   users    u ON u.id = s.user_id
         WHERE  s.token = ?'
    );
    $stmt->execute([$token]);
    $row = $stmt->fetch();

    if (!$row) {
        json_err('Invalid or expired token. Please log in again.', 401);
    }
    if (strtotime($row['expires_at']) < time()) {
        // Clean up expired token
        $db->prepare('DELETE FROM sessions WHERE token = ?')->execute([$token]);
        json_err('Session expired. Please log in again.', 401);
    }

    return $row;
}

// ─── Streak calculator ────────────────────────────────────────────
// Given a user_id, recalculate their current streak and update DB.
function recalc_streak(int $user_id): int {
    $db   = get_db();
    $stmt = $db->prepare(
        'SELECT DATE(submitted_at) AS day
         FROM   scores
         WHERE  user_id = ?
         GROUP  BY day
         ORDER  BY day DESC'
    );
    $stmt->execute([$user_id]);
    $days = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!$days) return 0;

    $streak   = 0;
    $expected = new DateTime('today');

    foreach ($days as $day) {
        $d = new DateTime($day);
        if ($d == $expected) {
            $streak++;
            $expected->modify('-1 day');
        } else {
            break;
        }
    }

    // Persist
    $db->prepare('UPDATE users SET streak = ? WHERE id = ?')->execute([$streak, $user_id]);
    return $streak;
}
