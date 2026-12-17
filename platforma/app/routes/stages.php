<?php
// Etapy (testy): ustawienia, terminy, kod dostępu, pytania, zadania praktyczne, lista dopuszczonych drużyn.
declare(strict_types=1);

function route_stages(): void
{
    finish_expired();
    $stages = all('SELECT * FROM stages ORDER BY position, opens_at, id');
    foreach ($stages as &$s) {
        $sid = (int)$s['id'];
        $s['n_questions'] = count(stage_question_ids($sid));
        $s['max_points'] = stage_max_points($sid);
        $s['n_running'] = (int)val('SELECT COUNT(*) FROM attempts WHERE stage_id = ? AND finished_at IS NULL', [$sid]);
        $s['n_done'] = (int)val('SELECT COUNT(DISTINCT team_id) FROM attempts WHERE stage_id = ? AND finished_at IS NOT NULL', [$sid]);
        $s['n_teams'] = $s['access'] === 'list' ? (int)val('SELECT COUNT(*) FROM stage_teams WHERE stage_id = ?', [$sid]) : (int)val('SELECT COUNT(*) FROM teams WHERE active = 1');
        $s['n_tasks'] = (int)val('SELECT COUNT(*) FROM tasks WHERE stage_id = ?', [$sid]);
        $s['state'] = stage_state($s);
    }
    unset($s);
    view('admin/stages', ['stages' => $stages]);
}

function blank_stage(): array
{
    return [
        'id' => 0, 'name' => '', 'kind' => 'test', 'description' => '', 'opens_at' => null, 'closes_at' => null,
        'duration_min' => 30, 'access_code' => random_code(), 'access' => 'all', 'shuffle_questions' => 1,
        'shuffle_options' => 1, 'show_score' => 0, 'results_published' => 0, 'qualify_count' => 25,
        'next_stage_id' => null, 'position' => (int)val('SELECT COALESCE(MAX(position), 0) FROM stages') + 1,
    ];
}

function route_stage_edit(): void
{
    $id = (int)get('id');
    $s = $id ? one('SELECT * FROM stages WHERE id = ?', [$id]) : blank_stage();
    if (!$s) {
        not_found('Nie ma takiego etapu.');
    }
    $tasks = $id ? all('SELECT * FROM tasks WHERE stage_id = ? ORDER BY position, id', [$id]) : [];
    $listed = $id ? array_map('intval', array_column(all('SELECT team_id FROM stage_teams WHERE stage_id = ?', [$id]), 'team_id')) : [];
    $errors = [];
    if (is_post()) {
        $s = array_merge($s, [
            'name' => mb_substr(post('name'), 0, 150),
            'kind' => post('kind') === 'practice' ? 'practice' : 'test',
            'description' => post('description'),
            'opens_at' => parse_dt(post('opens_at')),
            'closes_at' => parse_dt(post('closes_at')),
            'duration_min' => max(1, min(600, (int)post('duration_min'))),
            'access_code' => mb_strtoupper(preg_replace('/\s+/', '', post('access_code'))) ?: null,
            'access' => post('access') === 'list' ? 'list' : 'all',
            'shuffle_questions' => post('shuffle_questions') ? 1 : 0,
            'shuffle_options' => post('shuffle_options') ? 1 : 0,
            'show_score' => post('show_score') ? 1 : 0,
            'qualify_count' => max(0, (int)post('qualify_count')),
            'next_stage_id' => (int)post('next_stage_id') ?: null,
            'position' => (int)post('position'),
        ]);
        if ($s['name'] === '') {
            $errors[] = 'Wpisz nazwę etapu.';
        }
        if ($s['kind'] === 'test' && (!$s['opens_at'] || !$s['closes_at'])) {
            $errors[] = 'Podaj, od kiedy do kiedy drużyny mogą rozpocząć test.';
        }
        if ($s['opens_at'] && $s['closes_at'] && $s['closes_at'] <= $s['opens_at']) {
            $errors[] = 'Koniec okna musi być później niż początek.';
        }
        if ($s['next_stage_id'] === (int)$s['id']) {
            $s['next_stage_id'] = null;
        }
        $postedTasks = [];
        foreach ((array)($_POST['task'] ?? []) as $t) {
            $name = trim((string)($t['name'] ?? ''));
            if ($name !== '') {
                $postedTasks[] = ['id' => (int)($t['id'] ?? 0), 'name' => mb_substr($name, 0, 150), 'max_points' => parse_num($t['max'] ?? '') ?? 10];
            }
        }
        $listed = array_map('intval', (array)($_POST['teams'] ?? []));
        if (!$errors) {
            $row = $s;
            unset($row['id'], $row['created_at'], $row['results_published']);
            tx(function () use (&$s, $row, $postedTasks, $listed) {
                if ($s['id']) {
                    update('stages', $row, 'id = ?', [$s['id']]);
                } else {
                    $s['id'] = insert('stages', $row + ['created_at' => time()]);
                }
                $keep = [];
                foreach ($postedTasks as $i => $t) {
                    $data = ['stage_id' => $s['id'], 'name' => $t['name'], 'max_points' => $t['max_points'], 'position' => $i + 1];
                    if ($t['id'] && val('SELECT 1 FROM tasks WHERE id = ? AND stage_id = ?', [$t['id'], $s['id']])) {
                        update('tasks', $data, 'id = ?', [$t['id']]);
                        $keep[] = $t['id'];
                    } else {
                        $keep[] = insert('tasks', $data);
                    }
                }
                q('DELETE FROM tasks WHERE stage_id = ?' . ($keep ? ' AND id NOT IN (' . in_list($keep) . ')' : ''), array_merge([$s['id']], $keep));
                if ($s['access'] === 'list') {
                    q('DELETE FROM stage_teams WHERE stage_id = ?', [$s['id']]);
                    foreach (array_unique($listed) as $tid) {
                        if (val('SELECT 1 FROM teams WHERE id = ?', [$tid])) {
                            insert('stage_teams', ['stage_id' => $s['id'], 'team_id' => $tid]);
                        }
                    }
                }
            });
            flash('ok', 'Ustawienia etapu zostały zapisane.');
            redirect('admin/etap', ['id' => $s['id']]);
        }
        $tasks = $postedTasks;
    }
    view('admin/stage_edit', [
        's' => $s, 'tasks' => $tasks, 'listed' => $listed, 'errors' => $errors,
        'others' => all('SELECT id, name FROM stages WHERE id <> ? ORDER BY position, id', [(int)$s['id']]),
        'teams' => all('SELECT id, name, school, city FROM teams WHERE active = 1 ORDER BY name'),
        'attempts' => $s['id'] ? (int)val('SELECT COUNT(*) FROM attempts WHERE stage_id = ?', [$s['id']]) : 0,
    ]);
}

function route_stage_delete(): void
{
    $s = one('SELECT * FROM stages WHERE id = ?', [(int)post('id')]);
    if (!$s) {
        not_found();
    }
    if ((int)val('SELECT COUNT(*) FROM attempts WHERE stage_id = ?', [$s['id']])) {
        flash('error', 'Do tego etapu podeszły już drużyny, więc nie można go usunąć. Ich wyniki zostałyby utracone.');
        redirect('admin/etap', ['id' => $s['id']]);
    }
    update('stages', ['next_stage_id' => null], 'next_stage_id = ?', [$s['id']]);
    q('DELETE FROM stages WHERE id = ?', [$s['id']]);
    flash('ok', 'Etap „' . $s['name'] . '” został usunięty.');
    redirect('admin/etapy');
}

// Wybór pytań do etapu: ręcznie albo losowo po N z każdej kategorii.
function route_stage_questions(): void
{
    $s = one('SELECT * FROM stages WHERE id = ?', [(int)get('id')]);
    if (!$s) {
        not_found('Nie ma takiego etapu.');
    }
    $sid = (int)$s['id'];
    if (is_post()) {
        if (post('action') === 'random') {
            $added = 0;
            tx(function () use ($sid, &$added) {
                $max = (int)val('SELECT COALESCE(MAX(position), 0) FROM stage_questions WHERE stage_id = ?', [$sid]);
                foreach ((array)($_POST['n'] ?? []) as $catId => $n) {
                    $n = (int)$n;
                    if ($n <= 0) {
                        continue;
                    }
                    $pool = array_column(all(
                        "SELECT id FROM questions WHERE status = 'ready' AND category_id = ?
                         AND id NOT IN (SELECT question_id FROM stage_questions WHERE stage_id = ?)",
                        [(int)$catId, $sid]
                    ), 'id');
                    shuffle($pool);
                    foreach (array_slice($pool, 0, $n) as $qid) {
                        insert('stage_questions', ['stage_id' => $sid, 'question_id' => (int)$qid, 'position' => ++$max]);
                        $added++;
                    }
                }
            });
            flash('ok', 'Wylosowano ' . plural($added, 'pytanie', 'pytania', 'pytań') . ' spośród zatwierdzonych.');
        } else {
            $chosen = array_map('intval', (array)($_POST['q'] ?? []));
            tx(function () use ($sid, $chosen) {
                $current = array_map('intval', array_column(all('SELECT question_id FROM stage_questions WHERE stage_id = ?', [$sid]), 'question_id'));
                foreach (array_diff($current, $chosen) as $qid) {
                    q('DELETE FROM stage_questions WHERE stage_id = ? AND question_id = ?', [$sid, $qid]);
                }
                $max = (int)val('SELECT COALESCE(MAX(position), 0) FROM stage_questions WHERE stage_id = ?', [$sid]);
                foreach (array_diff($chosen, $current) as $qid) {
                    insert('stage_questions', ['stage_id' => $sid, 'question_id' => $qid, 'position' => ++$max]);
                }
            });
            flash('ok', 'Zapisano listę pytań etapu (' . plural(count($chosen), 'pytanie', 'pytania', 'pytań') . ').');
        }
        redirect('admin/etap/pytania', ['id' => $sid]);
    }
    $in = array_flip(stage_question_ids($sid));
    $qs = all("SELECT q.*, (SELECT COUNT(*) FROM options o WHERE o.question_id = q.id AND o.image IS NOT NULL) AS opt_images
               FROM questions q WHERE q.status <> 'archived' ORDER BY q.category_id, q.id");
    $byCat = [];
    foreach ($qs as $q) {
        $byCat[(int)$q['category_id']][] = $q;
    }
    $ready = [];
    foreach (all("SELECT category_id, COUNT(*) AS n FROM questions WHERE status = 'ready' AND id NOT IN (SELECT question_id FROM stage_questions WHERE stage_id = ?) GROUP BY category_id", [$sid]) as $r) {
        $ready[(int)$r['category_id']] = (int)$r['n'];
    }
    view('admin/stage_questions', [
        's' => $s, 'byCat' => $byCat, 'in' => $in, 'cats' => categories(), 'ready' => $ready,
        'attempts' => (int)val('SELECT COUNT(*) FROM attempts WHERE stage_id = ?', [$sid]),
        'max' => stage_max_points($sid),
    ]);
}
