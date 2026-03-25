<?php
// ─────────────────────────────────────────────────────────────────
//  GET /api/leaderboard.php
//  Public — no auth required.
//  Query params:
//    ?limit=20        — how many rows (max 100, default 20)
//    ?period=all      — "all" | "week" | "today"
//  Returns ranked list of users by best score, then streak.
// ─────────────────────────────────────────────────────────────────

require_once __DIR__ . '/_helpers.php';

require_method('GET');

$limit  = min((int) ($_GET['limit']  ?? 20), 100);
$period = $_GET['period'] ?? 'all';

$date_filter = match($period) {
    'today' => 'AND DATE(sc.submitted_at) = CURDATE()',
    'week'  => 'AND sc.submitted_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)',
    default => '',
};

$db   = get_db();
$sql  = "
    SELECT
        u.id,
        u.username,
        MAX(sc.score)           AS best_score,
        COUNT(sc.id)            AS games_played,
        u.streak,
        MAX(sc.submitted_at)    AS last_played
    FROM   scores sc
    JOIN   users  u  ON u.id = sc.user_id
    WHERE  1=1 {$date_filter}
    GROUP  BY u.id, u.username, u.streak
    ORDER  BY best_score DESC, u.streak DESC, games_played DESC
    LIMIT  {$limit}
";

$stmt = $db->query($sql);
$rows = $stmt->fetchAll();

// Add rank numbers
$ranked = array_map(function($row, $i) {
    return [
        'rank'        => $i + 1,
        'id'          => (int) $row['id'],
        'username'    => $row['username'],
        'best_score'  => (int) $row['best_score'],
        'games'       => (int) $row['games_played'],
        'streak'      => (int) $row['streak'],
        'last_played' => $row['last_played'],
    ];
}, $rows, array_keys($rows));

json_ok([
    'period'      => $period,
    'count'       => count($ranked),
    'leaderboard' => $ranked,
]);
