<?php
// Część dla drużyn: panel, rozpoczęcie testu, test z autozapisem, zakończenie, wyniki publiczne.
declare(strict_types=1);

function team_attempts(int $teamId): array
{
    $out = [];
    foreach (all('SELECT * FROM attempts WHERE team_id = ? ORDER BY id', [$teamId]) as $a) {
        $out[(int)$a['stage_id']][] = $a;
    }
    return $out;
}

function route_team_panel(): void
{
    $team = team();
    finish_expired();
    $stages = all('SELECT * FROM stages ORDER BY position, opens_at, id');
    $attempts = team_attempts((int)$team['id']);
    $items = [];
    foreach ($stages as $s) {
        $sid = (int)$s['id'];
        $access = team_has_access($s, (int)$team['id']);
        if (!$access && !(int)$s['results_published']) {
            continue;
        }
        $mine = $attempts[$sid] ?? [];
        $last = $mine ? end($mine) : null;
        $result = null;
        if ((int)$s['results_published'] && $s['kind'] !== 'practice') {
            foreach (stage_ranking($s)['rows'] as $row) {
                if ((int)$row['team']['id'] === (int)$team['id']) {
                    $result = $row;
                }
            }
        }
        $qualified = false;
        if ($s['next_stage_id']) {
            $qualified = (bool)val('SELECT 1 FROM stage_teams WHERE stage_id = ? AND team_id = ?', [$s['next_stage_id'], $team['id']]);
        }
        $items[] = [
            'stage' => $s,
            'state' => stage_state($s),
            'access' => $access,
            'attempts' => $mine,
            'last' => $last,
            'result' => $result,
            'qualified' => $qualified,
            'questions' => count(stage_question_ids($sid)),
        ];
    }
    view('team/panel', ['team' => $team, 'items' => $items]);
}

function route_team_start(): void
{
    $team = team();
    $s = one('SELECT * FROM stages WHERE id = ?', [(int)get('etap')]);
    if (!$s || !team_has_access($s, (int)$team['id'])) {
        not_found('Nie ma takiego etapu albo Wasza drużyna nie jest do niego zakwalifikowana.');
    }
    finish_expired((int)$s['id']);
    $open = one('SELECT * FROM attempts WHERE stage_id = ? AND team_id = ? AND finished_at IS NULL', [$s['id'], $team['id']]);
    if ($open) {
        redirect('test', ['id' => $open['id']]);
    }
    if ($s['kind'] !== 'practice' && val('SELECT 1 FROM attempts WHERE stage_id = ? AND team_id = ?', [$s['id'], $team['id']])) {
        flash('info', 'Ten test został już rozwiązany. Każda drużyna podchodzi do niego tylko raz.');
        redirect('panel');
    }
    $state = stage_state($s);
    $count = count(stage_question_ids((int)$s['id']));
    $error = null;
    if (is_post()) {
        $code = mb_strtoupper(preg_replace('/\s+/', '', post('code')));
        if ($state !== 'open') {
            $error = $state === 'soon' ? 'Test jeszcze się nie rozpoczął.' : 'Czas na rozpoczęcie testu już minął.';
        } elseif ($count === 0) {
            $error = 'Ten test nie ma jeszcze pytań. Poinformujcie opiekuna.';
        } elseif ($s['access_code'] !== null && $s['access_code'] !== '' && !hash_equals(mb_strtoupper($s['access_code']), $code)) {
            $error = 'Kod dostępu jest nieprawidłowy. Kod podaje opiekun albo komisja w sali.';
        } else {
            $id = tx(function () use ($s, $team) {
                $dupe = $s['kind'] !== 'practice'
                    ? one('SELECT id FROM attempts WHERE stage_id = ? AND team_id = ?', [$s['id'], $team['id']])
                    : one('SELECT id FROM attempts WHERE stage_id = ? AND team_id = ? AND finished_at IS NULL', [$s['id'], $team['id']]);
                if ($dupe) {
                    return (int)$dupe['id'];
                }
                $now = time();
                return insert('attempts', [
                    'stage_id' => $s['id'], 'team_id' => $team['id'],
                    'started_at' => $now, 'deadline_at' => attempt_deadline($s, $now),
                    'layout' => json_encode(build_layout($s)),
                    'ip' => client_ip(), 'user_agent' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 180),
                    'max_score' => stage_max_points((int)$s['id']),
                ]);
            });
            redirect('test', ['id' => $id]);
        }
    }
    view('team/start', ['team' => $team, 's' => $s, 'state' => $state, 'count' => $count, 'error' => $error]);
}

function own_attempt(int $id): array
{
    $a = one('SELECT * FROM attempts WHERE id = ? AND team_id = ?', [$id, team()['id']]);
    if (!$a) {
        not_found('Nie ma takiego podejścia do testu.');
    }
    return $a;
}

function route_team_test(): void
{
    $team = team();
    $a = own_attempt((int)get('id'));
    if (!$a['finished_at'] && time() > (int)$a['deadline_at'] + (int)cfg('grace_seconds')) {
        finish_attempt((int)$a['id'], 'time');
        $a['finished_at'] = time();
    }
    if ($a['finished_at']) {
        redirect('koniec', ['id' => $a['id']]);
    }
    $s = one('SELECT * FROM stages WHERE id = ?', [$a['stage_id']]);
    $layout = attempt_layout($a);
    $qs = questions_with_options($layout['q']);
    $answers = [];
    foreach (all('SELECT question_id, response FROM answers WHERE attempt_id = ?', [$a['id']]) as $r) {
        $answers[(int)$r['question_id']] = json_decode((string)$r['response'], true);
    }
    $list = [];
    foreach ($layout['q'] as $qid) {
        if (!isset($qs[$qid])) {
            continue;
        }
        $q = $qs[$qid];
        $ordered = [];
        foreach ($layout['o'][$qid] ?? array_keys($q['options']) as $oid) {
            if (isset($q['options'][$oid])) {
                $ordered[$oid] = $q['options'][$oid];
            }
        }
        foreach ($q['options'] as $oid => $o) {
            $ordered[$oid] ??= $o;
        }
        $q['options'] = $ordered;
        $list[] = $q;
    }
    header('Cache-Control: no-store');
    view('team/test', [
        'team' => $team, 's' => $s, 'a' => $a, 'questions' => $list, 'answers' => $answers,
    ], 'layout_test');
}

function api_attempt(array $in): array
{
    $a = one('SELECT * FROM attempts WHERE id = ? AND team_id = ?', [(int)($in['attempt'] ?? 0), team()['id']]);
    if (!$a) {
        json_out(['ok' => false, 'error' => 'attempt'], 404);
    }
    return $a;
}

// Autozapis: przyjmuje jedną lub kilka odpowiedzi naraz (kolejka z przeglądarki po utracie sieci).
function route_api_save(): void
{
    $in = json_in();
    $a = api_attempt($in);
    $now = time();
    if ($a['finished_at']) {
        json_out(['ok' => false, 'error' => 'finished', 'redirect' => url('koniec', ['id' => $a['id']])]);
    }
    if ($now > (int)$a['deadline_at'] + (int)cfg('grace_seconds')) {
        finish_attempt((int)$a['id'], 'time');
        json_out(['ok' => false, 'error' => 'time', 'redirect' => url('koniec', ['id' => $a['id']])]);
    }
    $layout = attempt_layout($a);
    $qs = questions_with_options($layout['q']);
    $items = isset($in['answers']) && is_array($in['answers']) ? $in['answers'] : [];
    $saved = [];
    foreach (array_slice($items, 0, 200) as $item) {
        $qid = (int)($item['q'] ?? 0);
        if (!isset($qs[$qid])) {
            continue;
        }
        $q = $qs[$qid];
        $raw = is_array($item['resp'] ?? null) ? $item['resp'] : [];
        if ($q['type'] === 'short') {
            $resp = ['t' => mb_substr(trim((string)($raw['t'] ?? '')), 0, 500)];
            $empty = $resp['t'] === '';
        } else {
            $valid = array_map('intval', array_keys($q['options']));
            $chosen = array_values(array_intersect($valid, array_map('intval', (array)($raw['o'] ?? []))));
            if ($q['type'] !== 'multi') {
                $chosen = array_slice($chosen, 0, 1);
            }
            $resp = ['o' => $chosen];
            $empty = !$chosen;
        }
        $json = json_encode($resp, JSON_UNESCAPED_UNICODE);
        if ($empty) {
            q('DELETE FROM answers WHERE attempt_id = ? AND question_id = ?', [$a['id'], $qid]);
        } elseif (update('answers', ['response' => $json, 'saved_at' => $now], 'attempt_id = ? AND question_id = ?', [$a['id'], $qid]) === 0) {
            try {
                insert('answers', ['attempt_id' => $a['id'], 'question_id' => $qid, 'response' => $json, 'saved_at' => $now]);
            } catch (PDOException $e) {
                // Równoczesny zapis tej samej odpowiedzi: wystarczy aktualizacja.
                update('answers', ['response' => $json, 'saved_at' => $now], 'attempt_id = ? AND question_id = ?', [$a['id'], $qid]);
            }
        }
        $saved[] = $qid;
    }
    json_out(['ok' => true, 'saved' => $saved, 'time' => $now, 'deadline' => (int)$a['deadline_at']]);
}

const EVENT_TYPES = [
    'hidden' => 'Przejście do innej karty lub programu',
    'blur' => 'Okno testu straciło aktywność',
    'fullscreen_exit' => 'Wyjście z trybu pełnoekranowego',
    'copy' => 'Próba kopiowania',
    'paste' => 'Próba wklejenia',
    'contextmenu' => 'Prawy przycisk myszy',
    'offline' => 'Utrata połączenia z internetem',
    'online' => 'Powrót połączenia',
    'reload' => 'Ponowne otwarcie strony testu',
    'extended' => 'Komisja wydłużyła czas',
    'reopened' => 'Komisja ponownie otworzyła test',
];

function route_api_event(): void
{
    $in = json_in();
    $a = api_attempt($in);
    $type = (string)($in['type'] ?? '');
    if (!$a['finished_at'] && isset(EVENT_TYPES[$type]) && !in_array($type, ['extended', 'reopened'], true) && (int)$a['events_count'] < 500) {
        insert('events', [
            'attempt_id' => $a['id'], 'type' => $type,
            'detail' => mb_substr((string)($in['detail'] ?? ''), 0, 180), 'created_at' => time(),
        ]);
        q('UPDATE attempts SET events_count = events_count + 1 WHERE id = ?', [$a['id']]);
    }
    json_out(['ok' => true]);
}

function route_api_finish(): void
{
    $in = json_in() ?: $_POST;
    $a = api_attempt($in);
    $reason = (($in['reason'] ?? '') === 'time' && time() >= (int)$a['deadline_at'] - 5) ? 'time' : 'team';
    finish_attempt((int)$a['id'], $reason);
    json_out(['ok' => true, 'redirect' => url('koniec', ['id' => $a['id']])]);
}

function route_team_done(): void
{
    $team = team();
    $a = own_attempt((int)get('id'));
    if (!$a['finished_at']) {
        if (time() <= (int)$a['deadline_at'] + (int)cfg('grace_seconds')) {
            redirect('test', ['id' => $a['id']]);
        }
        finish_attempt((int)$a['id'], 'time');
        $a = own_attempt((int)$a['id']);
    }
    $s = one('SELECT * FROM stages WHERE id = ?', [$a['stage_id']]);
    $layout = attempt_layout($a);
    $answered = (int)val('SELECT COUNT(*) FROM answers WHERE attempt_id = ?', [$a['id']]);
    $review = [];
    if ((int)$s['show_score']) {
        $qs = questions_with_options($layout['q']);
        $ans = [];
        foreach (all('SELECT * FROM answers WHERE attempt_id = ?', [$a['id']]) as $r) {
            $ans[(int)$r['question_id']] = $r;
        }
        foreach ($layout['q'] as $qid) {
            if (isset($qs[$qid])) {
                $r = $ans[$qid] ?? null;
                $p = $r ? ($r['override_points'] ?? $r['points']) : 0;
                $review[] = ['q' => $qs[$qid], 'points' => (float)$p, 'resp' => $r ? json_decode((string)$r['response'], true) : null];
            }
        }
    }
    view('team/done', ['team' => $team, 'a' => $a, 's' => $s, 'answered' => $answered, 'total' => count($layout['q']), 'review' => $review]);
}

function route_public_results(): void
{
    $id = (int)get('etap');
    $stages = all("SELECT * FROM stages WHERE results_published = 1 AND kind <> 'practice' ORDER BY position, id");
    $s = null;
    foreach ($stages as $st) {
        if ((int)$st['id'] === $id || (!$id && !$s)) {
            $s = $st;
        }
    }
    $ranking = $s ? stage_ranking($s) : null;
    $next = ($s && $s['next_stage_id']) ? array_flip(array_map('intval', array_column(all('SELECT team_id FROM stage_teams WHERE stage_id = ?', [$s['next_stage_id']]), 'team_id'))) : [];
    view('public_results', ['stages' => $stages, 's' => $s, 'ranking' => $ranking, 'qualified' => $next], staff() || team() ? 'layout' : 'layout_plain');
}
