<?php
// ─────────────────────────────────────────────────────────────────
//  POST /api/submit.php
//  Header: Authorization: Bearer <token>
//  Body:   { "score": 8, "total_questions": 10 }
//  Saves the score and returns updated streak + leaderboard rank.
// ─────────────────────────────────────────────────────────────────

require_once __DIR__ . '/_helpers.php';

require_method('POST');

$auth    = require_auth();
$user_id = (int) $auth['user_id'];
$body    = get_body();

$score = (int) ($body['score']           ?? -1);
$total = (int) ($body['total_questions'] ?? 10);

if ($score < 0 || $score > $total) {
    json_err('Invalid score value.');
}

$db = get_db();

// ─── Prevent duplicate submissions on the same day ────────────────
$dup = $db->prepare(
    'SELECT id FROM scores
     WHERE  user_id = ? AND DATE(submitted_at) = CURDATE()'
);
$dup->execute([$user_id]);
if ($dup->fetch()) {
    json_err('You have already submitted a score today. Come back tomorrow!', 409);
}

// ─── Save score ───────────────────────────────────────────────────
$db->prepare(
    'INSERT INTO scores (user_id, score, total_questions, submitted_at)
     VALUES (?, ?, ?, NOW())'
)->execute([$user_id, $score, $total]);

// ─── Recalculate streak ───────────────────────────────────────────
$streak = recalc_streak($user_id);

// ─── Global rank (by best score desc, then streak desc) ───────────
$rank_stmt = $db->prepare(
    'SELECT COUNT(*) + 1 AS rank_pos
     FROM (
         SELECT u.id, MAX(sc.score) AS best, u.streak AS stk
         FROM   scores sc JOIN users u ON u.id = sc.user_id
         GROUP  BY u.id
     ) sub
     WHERE sub.best > ? OR (sub.best = ? AND sub.stk > ?)'
);
$rank_stmt->execute([$score, $score, $streak]);
$rank = (int) $rank_stmt->fetchColumn();

json_ok([
    'message' => 'Score saved!',
    'score'   => $score,
    'streak'  => $streak,
    'rank'    => $rank,
]);
