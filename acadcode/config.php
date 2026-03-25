<?php
// ─────────────────────────────────────────────────────────────────
//  AcadCode — Database Configuration
//  Fill these in from your InfinityFree control panel:
//  Hosting Panel → MySQL Databases → your database details
// ─────────────────────────────────────────────────────────────────

define('DB_HOST', 'sqlXXX.infinityfree.com');   // e.g. sql308.infinityfree.com
define('DB_NAME', 'if0_XXXXXXXX_acadcode');      // your database name
define('DB_USER', 'if0_XXXXXXXX');               // your MySQL username
define('DB_PASS', 'your_password_here');         // your MySQL password

// Token expiry (seconds) — 7 days
define('TOKEN_TTL', 60 * 60 * 24 * 7);

// ─── Connection helper ────────────────────────────────────────────
function get_db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        http_response_code(500);
        die(json_encode(['error' => 'Database connection failed.']));
    }

    return $pdo;
}
