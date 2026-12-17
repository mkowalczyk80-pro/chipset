<?php
// Pytania etapu, ocenianie odpowiedzi, zamykanie podejść i ranking.
declare(strict_types=1);

// Pytania z odpowiedziami, indeksowane po id.
function questions_with_options(array $ids): array
{
    if (!$ids) {
        return [];
    }
    $qs = [];
    foreach (all('SELECT * FROM questions WHERE id IN (' . in_list($ids) . ')', $ids) as $q) {
        $q['options'] = [];
        $qs[(int)$q['id']] = $q;
    }
    foreach (all('SELECT * FROM options WHERE question_id IN (' . in_list($ids) . ') ORDER BY position, id', $ids) as $o) {
        $qs[(int)$o['question_id']]['options'][(int)$o['id']] = $o;
    }
    return $qs;
}

function stage_question_ids(int $stageId): array
{
    return array_map('intval', array_column(all(
        "SELECT sq.question_id FROM stage_questions sq JOIN questions q ON q.id = sq.question_id
         WHERE sq.stage_id = ? AND q.status <> 'archived' ORDER BY sq.position, sq.question_id",
        [$stageId]
    ), 'question_id'));
}

function stage_max_points(int $stageId): float
{
    return (float)val(
        "SELECT COALESCE(SUM(q.points), 0) FROM stage_questions sq JOIN questions q ON q.id = sq.question_id
         WHERE sq.stage_id = ? AND q.status <> 'archived'",
        [$stageId]
    );
}

// Punkty za jedną odpowiedź według klucza.
function grade_answer(array $q, ?array $resp): float
{
    $points = (float)$q['points'];
    if (!$resp) {
        return 0.0;
    }
    if ($q['type'] === 'short') {
        $given = norm_text((string)($resp['t'] ?? ''));
        if ($given === '') {
            return 0.0;
        }
        foreach (preg_split('/\R/u', (string)$q['accepted']) as $acc) {
            if ($acc !== '' && norm_text($acc) === $given) {
                return $points;
            }
        }
        return 0.0;
    }
    $chosen = array_map('intval', (array)($resp['o'] ?? []));
    $correct = [];
    foreach ($q['options'] as $id => $o) {
        if ((int)$o['correct']) {
            $correct[] = (int)$id;
        }
    }
    if (!$correct) {
        return 0.0;
    }
    sort($chosen);
    sort($correct);
    if ($q['type'] !== 'multi') {
        return (count($chosen) === 1 && $chosen === $correct) ? $points : 0.0;
    }
    if ($chosen === $correct) {
        return $points;
    }
    if (!(int)$q['partial']) {
        return 0.0;
    }
    // Punkty częściowe: (trafione − błędnie zaznaczone) / liczba poprawnych, nie mniej niż 0.
    $hit = count(array_intersect($chosen, $correct));
    $miss = count(array_diff($chosen, $correct));
    return round(max(0, ($hit - $miss) / count($correct)) * $points, 2);
}

function attempt_layout(array $attempt): array
{
    $l = json_decode((string)$attempt['layout'], true);
    return is_array($l) ? $l + ['q' => [], 'o' => []] : ['q' => [], 'o' => []];
}

// Przelicza punkty podejścia (po zakończeniu lub po zmianie klucza odpowiedzi).
function score_attempt(int $attemptId): array
{
    $a = one('SELECT * FROM attempts WHERE id = ?', [$attemptId]);
    $layout = attempt_layout($a);
    $qs = questions_with_options($layout['q']);
    $answers = [];
    foreach (all('SELECT * FROM answers WHERE attempt_id = ?', [$attemptId]) as $r) {
        $answers[(int)$r['question_id']] = $r;
    }
    $score = 0.0;
    $max = 0.0;
    foreach ($layout['q'] as $qid) {
        if (!isset($qs[$qid])) {
            continue;
        }
        $q = $qs[$qid];
        $max += (float)$q['points'];
        if (isset($answers[$qid])) {
            $p = grade_answer($q, json_decode((string)$answers[$qid]['response'], true));
            if ((float)$answers[$qid]['points'] !== $p || $answers[$qid]['points'] === null) {
                update('answers', ['points' => $p], 'id = ?', [$answers[$qid]['id']]);
            }
            $score += $answers[$qid]['override_points'] !== null ? (float)$answers[$qid]['override_points'] : $p;
        }
    }
    update('attempts', ['score' => round($score, 2), 'max_score' => round($max, 2)], 'id = ?', [$attemptId]);
    return ['score' => round($score, 2), 'max' => round($max, 2)];
}

function finish_attempt(int $attemptId, string $reason): void
{
    $a = one('SELECT * FROM attempts WHERE id = ?', [$attemptId]);
    if (!$a || $a['finished_at']) {
        return;
    }
    $end = min(time(), (int)$a['deadline_at']);
    // Warunek w zapytaniu chroni przed podwójnym zamknięciem przy równoczesnych żądaniach.
    $n = q('UPDATE attempts SET finished_at = ?, finish_reason = ? WHERE id = ? AND finished_at IS NULL', [$end, $reason, $attemptId])->rowCount();
    if ($n) {
        score_attempt($attemptId);
    }
}

// Zamyka podejścia, którym minął czas (np. drużyna zamknęła przeglądarkę).
function finish_expired(?int $stageId = null): void
{
    $limit = time() - (int)cfg('grace_seconds');
    $sql = 'SELECT id FROM attempts WHERE finished_at IS NULL AND deadline_at < ?';
    $params = [$limit];
    if ($stageId) {
        $sql .= ' AND stage_id = ?';
        $params[] = $stageId;
    }
    foreach (all($sql, $params) as $r) {
        finish_attempt((int)$r['id'], 'time');
    }
}

function stage_state(array $s, ?int $now = null): string
{
    $now ??= time();
    if ($s['kind'] === 'practice') {
        if ($s['closes_at'] && $now > (int)$s['closes_at']) {
            return 'closed';
        }
        return ($s['opens_at'] && $now < (int)$s['opens_at']) ? 'soon' : 'open';
    }
    if (!$s['opens_at'] || $now < (int)$s['opens_at']) {
        return 'soon';
    }
    if ($s['closes_at'] && $now > (int)$s['closes_at']) {
        return 'closed';
    }
    return 'open';
}

const STAGE_STATE = ['soon' => 'Jeszcze zamknięty', 'open' => 'Otwarty', 'closed' => 'Zakończony'];

function team_has_access(array $stage, int $teamId): bool
{
    if ($stage['access'] !== 'list') {
        return true;
    }
    return (bool)val('SELECT 1 FROM stage_teams WHERE stage_id = ? AND team_id = ?', [$stage['id'], $teamId]);
}

// Termin końca podejścia: start + czas trwania, ale nie później niż zamknięcie okna etapu.
function attempt_deadline(array $stage, int $start): int
{
    $d = $start + (int)$stage['duration_min'] * 60;
    if ($stage['kind'] !== 'practice' && $stage['closes_at']) {
        $d = min($d, (int)$stage['closes_at']);
    }
    return $d;
}

function build_layout(array $stage): array
{
    $ids = stage_question_ids((int)$stage['id']);
    if ((int)$stage['shuffle_questions']) {
        shuffle($ids);
    }
    $opts = [];
    $qs = questions_with_options($ids);
    foreach ($ids as $qid) {
        $o = array_keys($qs[$qid]['options']);
        if ((int)$stage['shuffle_options'] && $qs[$qid]['type'] !== 'tf') {
            shuffle($o);
        }
        $opts[$qid] = $o;
    }
    return ['q' => $ids, 'o' => $opts];
}

// Ranking etapu: punkty malejąco, przy remisie krótszy czas (regulamin §4 ust. 9).
// W etapie z zadaniami praktycznymi liczy się suma testu i zadań.
function stage_ranking(array $stage): array
{
    $sid = (int)$stage['id'];
    finish_expired($sid);
    $tasks = all('SELECT * FROM tasks WHERE stage_id = ? ORDER BY position, id', [$sid]);
    $taskScores = [];
    if ($tasks) {
        foreach (all('SELECT ts.* FROM task_scores ts JOIN tasks t ON t.id = ts.task_id WHERE t.stage_id = ?', [$sid]) as $r) {
            $taskScores[(int)$r['team_id']][(int)$r['task_id']] = $r['points'] === null ? null : (float)$r['points'];
        }
    }
    if ($stage['access'] === 'list') {
        $teams = all('SELECT t.* FROM teams t JOIN stage_teams st ON st.team_id = t.id WHERE st.stage_id = ? ORDER BY t.name', [$sid]);
    } else {
        $teams = all('SELECT * FROM teams WHERE active = 1 ORDER BY name');
    }
    // Do rankingu liczy się pierwsze podejście drużyny (w teście próbnym może być ich więcej).
    $attempts = [];
    foreach (all('SELECT * FROM attempts WHERE stage_id = ? ORDER BY id', [$sid]) as $a) {
        $attempts[(int)$a['team_id']] ??= $a;
    }
    $limit = (int)$stage['duration_min'] * 60;
    $rows = [];
    foreach ($teams as $t) {
        $tid = (int)$t['id'];
        $a = $attempts[$tid] ?? null;
        $time = ($a && $a['finished_at']) ? min($limit, (int)$a['finished_at'] - (int)$a['started_at']) : null;
        $test = ($a && $a['finished_at']) ? (float)$a['score'] : null;
        $practical = null;
        if ($tasks) {
            foreach ($tasks as $task) {
                $v = $taskScores[$tid][(int)$task['id']] ?? null;
                if ($v !== null) {
                    $practical = ($practical ?? 0) + $v;
                }
            }
        }
        $total = ($test === null && $practical === null) ? null : ($test ?? 0) + ($practical ?? 0);
        $rows[] = [
            'team' => $t,
            'attempt' => $a,
            'status' => !$a ? 'none' : ($a['finished_at'] ? 'done' : 'running'),
            'test' => $test,
            'time' => $time,
            'tasks' => $taskScores[$tid] ?? [],
            'practical' => $practical,
            'total' => $total,
        ];
    }
    usort($rows, function ($a, $b) {
        if (($a['total'] === null) !== ($b['total'] === null)) {
            return $a['total'] === null ? 1 : -1;
        }
        if ($a['total'] !== $b['total']) {
            return $b['total'] <=> $a['total'];
        }
        if ($a['time'] !== $b['time']) {
            return ($a['time'] ?? PHP_INT_MAX) <=> ($b['time'] ?? PHP_INT_MAX);
        }
        return strcmp($a['team']['name'], $b['team']['name']);
    });
    $place = 0;
    $prev = null;
    foreach ($rows as $i => &$r) {
        if ($r['total'] === null) {
            $r['place'] = null;
            continue;
        }
        $key = $r['total'] . '|' . $r['time'];
        if ($key !== $prev) {
            $place = $i + 1;
        }
        $r['place'] = $place;
        $r['tie'] = false;
        $prev = $key;
    }
    unset($r);
    // Pełny remis (te same punkty i ten sam czas) zaznaczamy dla komisji.
    $count = array_count_values(array_map(fn ($r) => (string)$r['place'], array_filter($rows, fn ($r) => $r['place'] !== null)));
    foreach ($rows as &$r) {
        if ($r['place'] !== null && $count[(string)$r['place']] > 1) {
            $r['tie'] = true;
        }
    }
    unset($r);
    return ['rows' => $rows, 'tasks' => $tasks];
}
