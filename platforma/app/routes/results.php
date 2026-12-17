<?php
// Pulpit, monitor na żywo, wyniki, kwalifikacja do finału, zadania praktyczne, przegląd prac, konta komisji.
declare(strict_types=1);

function route_admin_home(): void
{
    finish_expired();
    $stages = all('SELECT * FROM stages ORDER BY position, opens_at, id');
    foreach ($stages as &$s) {
        $s['state'] = stage_state($s);
        $s['n_running'] = (int)val('SELECT COUNT(*) FROM attempts WHERE stage_id = ? AND finished_at IS NULL', [$s['id']]);
        $s['n_done'] = (int)val('SELECT COUNT(DISTINCT team_id) FROM attempts WHERE stage_id = ? AND finished_at IS NOT NULL', [$s['id']]);
        $s['n_questions'] = count(stage_question_ids((int)$s['id']));
    }
    unset($s);
    $stats = [
        'teams' => (int)val('SELECT COUNT(*) FROM teams WHERE active = 1'),
        'schools' => (int)val('SELECT COUNT(DISTINCT LOWER(school)) FROM teams WHERE active = 1'),
        'no_pass' => (int)val('SELECT COUNT(*) FROM teams WHERE active = 1 AND password_hash IS NULL'),
        'questions' => (int)val("SELECT COUNT(*) FROM questions WHERE status = 'ready'"),
        'drafts' => (int)val("SELECT COUNT(*) FROM questions WHERE status = 'draft'"),
        'with_images' => (int)val("SELECT COUNT(*) FROM questions q WHERE status <> 'archived' AND (image IS NOT NULL OR EXISTS (SELECT 1 FROM options o WHERE o.question_id = q.id AND o.image IS NOT NULL))"),
        'logged' => (int)val('SELECT COUNT(*) FROM teams WHERE active = 1 AND last_login_at IS NOT NULL'),
    ];
    view('admin/home', ['stages' => $stages, 'stats' => $stats]);
}

function stage_or_404(string $param = 'etap'): array
{
    $s = one('SELECT * FROM stages WHERE id = ?', [(int)get($param)]);
    if (!$s) {
        $s = one('SELECT * FROM stages ORDER BY position, id');
        if (!$s) {
            flash('info', 'Najpierw utwórz etap konkursu.');
            redirect('admin/etapy');
        }
    }
    return $s;
}

function route_monitor(): void
{
    $s = stage_or_404();
    view('admin/monitor', ['s' => $s, 'stages' => all('SELECT id, name FROM stages ORDER BY position, id')]);
}

// Dane monitora odświeżane co kilka sekund przez JavaScript.
function route_monitor_data(): void
{
    $s = stage_or_404();
    $sid = (int)$s['id'];
    finish_expired($sid);
    $now = time();
    $total = count(stage_question_ids($sid));
    $rows = [];
    foreach (all('SELECT a.*, t.name, t.school, t.login, (SELECT COUNT(*) FROM answers r WHERE r.attempt_id = a.id) AS answered,
                  (SELECT MAX(saved_at) FROM answers r WHERE r.attempt_id = a.id) AS last_save
                  FROM attempts a JOIN teams t ON t.id = a.team_id WHERE a.stage_id = ? ORDER BY a.finished_at IS NOT NULL, a.started_at DESC', [$sid]) as $a) {
        $rows[] = [
            'id' => (int)$a['id'], 'team' => $a['name'], 'school' => $a['school'], 'login' => $a['login'],
            'started' => fmt_time((int)$a['started_at']),
            'left' => $a['finished_at'] ? null : max(0, (int)$a['deadline_at'] - $now),
            'finished' => $a['finished_at'] ? fmt_time((int)$a['finished_at']) : null,
            'reason' => $a['finish_reason'],
            'answered' => (int)$a['answered'], 'total' => count(attempt_layout($a)['q']) ?: $total,
            'events' => (int)$a['events_count'],
            'idle' => $a['finished_at'] ? null : $now - (int)($a['last_save'] ?: $a['started_at']),
            'url' => url('admin/podejscie', ['id' => $a['id']]),
        ];
    }
    $eligible = $s['access'] === 'list' ? (int)val('SELECT COUNT(*) FROM stage_teams WHERE stage_id = ?', [$sid]) : (int)val('SELECT COUNT(*) FROM teams WHERE active = 1');
    json_out([
        'ok' => true, 'now' => fmt_time($now), 'state' => STAGE_STATE[stage_state($s)],
        'running' => count(array_filter($rows, fn ($r) => $r['finished'] === null)),
        'done' => count(array_filter($rows, fn ($r) => $r['finished'] !== null)),
        'eligible' => $eligible, 'rows' => $rows,
    ]);
}

function route_results(): void
{
    $s = stage_or_404();
    $ranking = stage_ranking($s);
    $next = $s['next_stage_id'] ? one('SELECT * FROM stages WHERE id = ?', [$s['next_stage_id']]) : null;
    $qualified = $next ? array_flip(array_map('intval', array_column(all('SELECT team_id FROM stage_teams WHERE stage_id = ?', [$next['id']]), 'team_id'))) : [];
    view('admin/results', [
        's' => $s, 'ranking' => $ranking, 'next' => $next, 'qualified' => $qualified,
        'stages' => all('SELECT id, name FROM stages ORDER BY position, id'),
        'max' => stage_max_points((int)$s['id']),
    ]);
}

function route_results_export(): void
{
    $s = stage_or_404();
    $ranking = stage_ranking($s);
    $header = ['Miejsce', 'Drużyna', 'Login', 'Szkoła', 'Miejscowość', 'Opiekun', 'E-mail opiekuna', 'Uczeń 1', 'Uczeń 2', 'Test (pkt)', 'Czas testu'];
    foreach ($ranking['tasks'] as $t) {
        $header[] = $t['name'] . ' (max ' . pts($t['max_points']) . ')';
    }
    if ($ranking['tasks']) {
        $header[] = 'Zadania praktyczne';
        $header[] = 'Razem';
    }
    $rows = [];
    foreach ($ranking['rows'] as $r) {
        $t = $r['team'];
        $row = [$r['place'] ?? '', $t['name'], $t['login'], $t['school'], $t['city'], $t['guardian_name'], $t['guardian_email'], $t['member1'], $t['member2'],
            $r['test'] === null ? ($r['status'] === 'none' ? 'nie przystąpiła' : 'w trakcie') : pts($r['test']), fmt_dur($r['time'])];
        foreach ($ranking['tasks'] as $task) {
            $row[] = pts($r['tasks'][(int)$task['id']] ?? null);
        }
        if ($ranking['tasks']) {
            $row[] = pts($r['practical']);
            $row[] = pts($r['total']);
        }
        $rows[] = $row;
    }
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtr(mb_strtolower($s['name']), ['ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z'])), '-');
    csv_download('wyniki-' . $slug . '-' . date('Y-m-d') . '.csv', $header, $rows);
}

// Kwalifikacja: N najlepszych drużyn (punkty, przy remisie czas) trafia na listę następnego etapu.
function route_results_qualify(): void
{
    $s = stage_or_404();
    if (!$s['next_stage_id']) {
        flash('error', 'Ustaw najpierw w ustawieniach etapu, do którego etapu przechodzą najlepsze drużyny.');
        redirect('admin/wyniki', ['etap' => $s['id']]);
    }
    $ranking = stage_ranking($s);
    $n = (int)$s['qualify_count'];
    $ids = [];
    if (post('mode') === 'manual') {
        $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    } else {
        foreach ($ranking['rows'] as $r) {
            if ($r['place'] !== null && count($ids) < $n) {
                $ids[] = (int)$r['team']['id'];
            }
        }
    }
    tx(function () use ($s, $ids) {
        q('DELETE FROM stage_teams WHERE stage_id = ?', [$s['next_stage_id']]);
        foreach ($ids as $id) {
            insert('stage_teams', ['stage_id' => $s['next_stage_id'], 'team_id' => $id]);
        }
        update('stages', ['access' => 'list'], 'id = ?', [$s['next_stage_id']]);
    });
    flash('ok', 'Do następnego etapu zakwalifikowano ' . plural(count($ids), 'drużynę', 'drużyny', 'drużyn') . '.');
    redirect('admin/wyniki', ['etap' => $s['id']]);
}

function route_results_publish(): void
{
    $s = stage_or_404();
    $on = post('publish') === '1' ? 1 : 0;
    update('stages', ['results_published' => $on], 'id = ?', [$s['id']]);
    flash('ok', $on ? 'Wyniki są opublikowane: drużyny widzą swoje miejsce, a lista jest na stronie wyników.' : 'Wyniki zostały ukryte.');
    redirect('admin/wyniki', ['etap' => $s['id']]);
}

// Punkty za zadania praktyczne (finał, część II), wpisywane przez komisję.
function route_practical(): void
{
    $s = stage_or_404();
    $sid = (int)$s['id'];
    $tasks = all('SELECT * FROM tasks WHERE stage_id = ? ORDER BY position, id', [$sid]);
    if ($s['access'] === 'list') {
        $teams = all('SELECT t.* FROM teams t JOIN stage_teams st ON st.team_id = t.id WHERE st.stage_id = ? ORDER BY t.school, t.name', [$sid]);
    } else {
        $teams = all('SELECT * FROM teams WHERE active = 1 ORDER BY school, name');
    }
    $errors = [];
    if (is_post()) {
        $taskMax = array_column($tasks, 'max_points', 'id');
        tx(function () use ($teams, $taskMax, &$errors) {
            foreach ($teams as $t) {
                foreach ($taskMax as $taskId => $max) {
                    $raw = $_POST['p'][$t['id']][$taskId] ?? null;
                    if ($raw === null) {
                        continue;
                    }
                    $v = trim((string)$raw) === '' ? null : parse_num($raw);
                    if ($v !== null && ($v < 0 || $v > (float)$max)) {
                        $errors[] = $t['name'] . ': punkty muszą być w zakresie 0–' . pts($max) . '.';
                        continue;
                    }
                    $data = ['points' => $v, 'updated_at' => time(), 'updated_by' => staff()['id']];
                    if (update('task_scores', $data, 'task_id = ? AND team_id = ?', [$taskId, $t['id']]) === 0) {
                        insert('task_scores', $data + ['task_id' => $taskId, 'team_id' => $t['id']]);
                    }
                }
            }
        });
        if ($errors) {
            foreach (array_slice($errors, 0, 8) as $e) {
                flash('error', $e);
            }
        } else {
            flash('ok', 'Punkty za zadania praktyczne zostały zapisane.');
        }
        redirect('admin/praktyczne', ['etap' => $sid]);
    }
    $scores = [];
    foreach (all('SELECT ts.* FROM task_scores ts JOIN tasks t ON t.id = ts.task_id WHERE t.stage_id = ?', [$sid]) as $r) {
        $scores[(int)$r['team_id']][(int)$r['task_id']] = $r['points'];
    }
    view('admin/practical', ['s' => $s, 'tasks' => $tasks, 'teams' => $teams, 'scores' => $scores,
        'stages' => all('SELECT s.id, s.name FROM stages s WHERE EXISTS (SELECT 1 FROM tasks t WHERE t.stage_id = s.id) ORDER BY position, id')]);
}

// Przegląd pracy drużyny: odpowiedzi, punkty, zmiana punktów przez komisję, log aktywności, dodatkowy czas.
function route_attempt(): void
{
    $a = one('SELECT * FROM attempts WHERE id = ?', [(int)get('id')]);
    if (!$a) {
        not_found('Nie ma takiego podejścia.');
    }
    $aid = (int)$a['id'];
    if (is_post()) {
        $action = post('action');
        if ($action === 'override') {
            foreach ((array)($_POST['ov'] ?? []) as $qid => $v) {
                $v = trim((string)$v) === '' ? null : parse_num($v);
                if (update('answers', ['override_points' => $v], 'attempt_id = ? AND question_id = ?', [$aid, (int)$qid]) === 0 && $v !== null) {
                    insert('answers', ['attempt_id' => $aid, 'question_id' => (int)$qid, 'response' => null, 'override_points' => $v, 'saved_at' => time()]);
                }
            }
            score_attempt($aid);
            flash('ok', 'Punkty zostały zapisane i przeliczone.');
        } elseif ($action === 'extend' && is_admin()) {
            $min = max(1, min(60, (int)post('minutes')));
            $base = max(time(), (int)$a['deadline_at']);
            update('attempts', ['deadline_at' => $base + $min * 60, 'finished_at' => null, 'finish_reason' => null], 'id = ?', [$aid]);
            insert('events', ['attempt_id' => $aid, 'type' => $a['finished_at'] ? 'reopened' : 'extended', 'detail' => "+$min min, " . staff()['name'], 'created_at' => time()]);
            flash('ok', "Drużyna ma $min min więcej. Jeśli test był zakończony, został ponownie otwarty: drużyna wraca do niego po odświeżeniu strony.");
        } elseif ($action === 'finish') {
            finish_attempt($aid, 'admin');
            flash('ok', 'Test drużyny został zakończony przez komisję.');
        } elseif ($action === 'delete' && is_admin()) {
            q('DELETE FROM attempts WHERE id = ?', [$aid]);
            flash('ok', 'Podejście zostało usunięte. Drużyna może rozpocząć test od nowa.');
            redirect('admin/monitor', ['etap' => $a['stage_id']]);
        }
        redirect('admin/podejscie', ['id' => $aid]);
    }
    if (!$a['finished_at'] && time() > (int)$a['deadline_at'] + (int)cfg('grace_seconds')) {
        finish_attempt($aid, 'time');
        $a = one('SELECT * FROM attempts WHERE id = ?', [$aid]);
    }
    $layout = attempt_layout($a);
    $qs = questions_with_options($layout['q']);
    $answers = [];
    foreach (all('SELECT * FROM answers WHERE attempt_id = ?', [$aid]) as $r) {
        $answers[(int)$r['question_id']] = $r;
    }
    view('admin/attempt', [
        'a' => $a, 'team' => one('SELECT * FROM teams WHERE id = ?', [$a['team_id']]),
        's' => one('SELECT * FROM stages WHERE id = ?', [$a['stage_id']]),
        'layout' => $layout, 'qs' => $qs, 'answers' => $answers, 'cats' => categories(),
        'events' => all('SELECT * FROM events WHERE attempt_id = ? ORDER BY id', [$aid]),
    ]);
}

function route_users(): void
{
    $errors = [];
    if (is_post()) {
        $action = post('action');
        if ($action === 'add') {
            $login = mb_strtolower(post('login'));
            $pass = (string)($_POST['password'] ?? '');
            if (post('name') === '' || !preg_match('/^[a-z0-9._@-]{3,60}$/', $login)) {
                $errors[] = 'Podaj imię i nazwisko oraz login (małe litery, cyfry, kropka, myślnik, @).';
            } elseif (val('SELECT 1 FROM users WHERE LOWER(login) = ?', [$login]) || val('SELECT 1 FROM teams WHERE LOWER(login) = ?', [$login])) {
                $errors[] = 'Ten login jest już zajęty.';
            } elseif (mb_strlen($pass) < 10) {
                $errors[] = 'Hasło musi mieć co najmniej 10 znaków.';
            } else {
                insert('users', ['login' => $login, 'name' => post('name'), 'email' => post('email') ?: null,
                    'role' => post('role') === 'admin' ? 'admin' : 'komisja',
                    'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'created_at' => time()]);
                flash('ok', 'Dodano konto ' . post('name') . '.');
                redirect('admin/uzytkownicy');
            }
        } elseif ($action === 'toggle') {
            $id = (int)post('id');
            if ($id === (int)staff()['id']) {
                flash('error', 'Nie możesz wyłączyć własnego konta.');
            } else {
                q('UPDATE users SET active = 1 - active WHERE id = ?', [$id]);
                flash('ok', 'Zmieniono stan konta.');
            }
            redirect('admin/uzytkownicy');
        } elseif ($action === 'reset') {
            $pass = random_password(12);
            update('users', ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)], 'id = ?', [(int)post('id')]);
            flash('ok', 'Nowe hasło: ' . $pass . ' (przekaż je osobie i poproś o zmianę po zalogowaniu).');
            redirect('admin/uzytkownicy');
        }
    }
    view('admin/users', ['users' => all('SELECT * FROM users ORDER BY role, name'), 'errors' => $errors]);
}
