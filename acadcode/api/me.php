<?php
// ─────────────────────────────────────────────────────────────────
//  GET /api/me.php
//  Header: Authorization: Bearer <token>
//  Returns the current user's profile + score history.
// ─────────────────────────────────────────────────────────────────

require_once __DIR__ . '/_helpers.php';

require_method('GET');

$auth    = require_auth();
$user_id = (int) $auth['user_id'];
$db      = get_db();

// ─── Aggregate stats ──────────────────────────────────────────────
$stats = $db->prepare(
    'SELECT COUNT(*) AS games,
            COALESCE(MAX(score), 0)  AS best,
            COALESCE(SUM(score), 0)  AS total,
            COALESCE(AVG(score), 0)  AS avg
     FROM   scores WHERE user_id = ?'
);
$stats->execute([$user_id]);
$s = $stats->fetch();

// ─── Recent 5 scores ──────────────────────────────────────────────
$hist = $db->prepare(
    'SELECT score, total_questions, submitted_at
     FROM   scores
     WHERE  user_id = ?
     ORDER  BY submitted_at DESC
     LIMIT  5'
);
$hist->execute([$user_id]);
$history = $hist->fetchAll();

// ─── Recalculate streak ───────────────────────────────────────────
$streak = recalc_streak($user_id);

json_ok([
    'user' => [
        'id'       => $user_id,
        'username' => $auth['username'],
        'email'    => $auth['email'],
        'streak'   => $streak,
        'games'    => (int)   $s['games'],
        'best'     => (int)   $s['best'],
        'total'    => (int)   $s['total'],
        'avg'      => round((float) $s['avg'], 1),
        'history'  => $history,
    ],
]);
