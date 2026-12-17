<?php
// Bank pytań: lista, edytor ze zdjęciami, podgląd, kopiowanie, import i eksport CSV, kategorie.
declare(strict_types=1);

function categories(): array
{
    $out = [];
    foreach (all('SELECT * FROM categories ORDER BY position, id') as $c) {
        $out[(int)$c['id']] = $c;
    }
    return $out;
}

function route_questions(): void
{
    $f = [
        'kat' => (int)get('kat'), 'typ' => get('typ'), 'status' => get('status'),
        'szukaj' => get('szukaj'), 'etap' => (int)get('etap'),
    ];
    $where = ['1 = 1'];
    $p = [];
    if ($f['kat']) {
        $where[] = 'q.category_id = ?';
        $p[] = $f['kat'];
    }
    if (isset(QUESTION_TYPES[$f['typ']])) {
        $where[] = 'q.type = ?';
        $p[] = $f['typ'];
    }
    if (isset(QUESTION_STATUS[$f['status']])) {
        $where[] = 'q.status = ?';
        $p[] = $f['status'];
    } else {
        $where[] = "q.status <> 'archived'";
    }
    if ($f['szukaj'] !== '') {
        $where[] = 'LOWER(q.body) LIKE ?';
        $p[] = '%' . mb_strtolower($f['szukaj']) . '%';
    }
    if ($f['etap']) {
        $where[] = 'q.id IN (SELECT question_id FROM stage_questions WHERE stage_id = ?)';
        $p[] = $f['etap'];
    }
    $list = all('SELECT q.*, (SELECT COUNT(*) FROM options o WHERE o.question_id = q.id AND o.image IS NOT NULL) AS opt_images
                 FROM questions q WHERE ' . implode(' AND ', $where) . ' ORDER BY q.category_id, q.id DESC', $p);
    $inStages = [];
    foreach (all('SELECT sq.question_id, s.id, s.name FROM stage_questions sq JOIN stages s ON s.id = sq.stage_id ORDER BY s.position, s.id') as $r) {
        $inStages[(int)$r['question_id']][] = $r;
    }
    $counts = [];
    foreach (all("SELECT category_id, COUNT(*) AS n FROM questions WHERE status <> 'archived' GROUP BY category_id") as $r) {
        $counts[(int)$r['category_id']] = (int)$r['n'];
    }
    view('admin/questions', [
        'list' => $list, 'f' => $f, 'cats' => categories(), 'counts' => $counts, 'inStages' => $inStages,
        'stages' => all('SELECT id, name FROM stages ORDER BY position, id'),
    ]);
}

function load_question(int $id): ?array
{
    $q = $id ? questions_with_options([$id])[$id] ?? null : null;
    return $q;
}

function blank_question(): array
{
    return [
        'id' => 0, 'category_id' => (int)get('kat') ?: null, 'type' => 'single', 'body' => '', 'image' => null, 'image_alt' => '',
        'points' => 1, 'difficulty' => 2, 'partial' => 0, 'accepted' => '', 'explanation' => '', 'status' => 'draft',
        'options' => [
            'n1' => ['id' => 0, 'body' => '', 'image' => null, 'image_alt' => '', 'correct' => 1],
            'n2' => ['id' => 0, 'body' => '', 'image' => null, 'image_alt' => '', 'correct' => 0],
            'n3' => ['id' => 0, 'body' => '', 'image' => null, 'image_alt' => '', 'correct' => 0],
            'n4' => ['id' => 0, 'body' => '', 'image' => null, 'image_alt' => '', 'correct' => 0],
        ],
    ];
}

function question_used(int $id): int
{
    return (int)val('SELECT COUNT(DISTINCT attempt_id) FROM answers WHERE question_id = ?', [$id]);
}

function route_question_edit(): void
{
    $id = (int)get('id');
    $q = $id ? load_question($id) : blank_question();
    if (!$q) {
        not_found('Nie ma takiego pytania.');
    }
    $errors = [];
    if (is_post()) {
        [$q, $errors] = question_save($q);
        if (!$errors) {
            $msg = $id ? 'Zmiany w pytaniu zostały zapisane.' : 'Pytanie zostało dodane.';
            if ($id && ($n = question_used($id))) {
                $msg .= ' Punkty w ' . plural($n, 'teście', 'testach', 'testach') . ' z tym pytaniem zostały przeliczone.';
            }
            flash('ok', $msg);
            if (post('next') === '1') {
                redirect('admin/pytanie', ['kat' => $q['category_id'], 'etap' => post('add_stage')]);
            }
            redirect('admin/pytanie', ['id' => $q['id']]);
        }
    }
    view('admin/question_edit', [
        'q' => $q, 'errors' => $errors, 'cats' => categories(), 'used' => $q['id'] ? question_used((int)$q['id']) : 0,
        'stages' => all('SELECT id, name FROM stages ORDER BY position, id'),
        'inStages' => $q['id'] ? array_map('intval', array_column(all('SELECT stage_id FROM stage_questions WHERE question_id = ?', [$q['id']]), 'stage_id')) : [],
        'addStage' => (int)get('etap'),
    ]);
}

// Zapis pytania z formularza. Zwraca [pytanie, błędy].
function question_save(array $old): array
{
    $errors = [];
    $type = post('type');
    if (!isset(QUESTION_TYPES[$type])) {
        $type = 'single';
    }
    $q = [
        'id' => (int)$old['id'],
        'category_id' => (int)post('category_id') ?: null,
        'type' => $type,
        'body' => post('body'),
        'image' => $old['image'],
        'image_alt' => mb_substr(post('image_alt'), 0, 180),
        'points' => parse_num(post('points')),
        'difficulty' => max(1, min(3, (int)post('difficulty'))),
        'partial' => post('partial') ? 1 : 0,
        'accepted' => trim(preg_replace('/\R+/u', "\n", post('accepted'))),
        'explanation' => post('explanation'),
        'status' => isset(QUESTION_STATUS[post('status')]) ? post('status') : 'draft',
        'options' => [],
    ];
    if ($q['body'] === '') {
        $errors[] = 'Wpisz treść pytania.';
    }
    if ($q['points'] === null || $q['points'] <= 0) {
        $errors[] = 'Liczba punktów musi być większa od zera.';
        $q['points'] = $q['points'] ?? 1;
    }
    $oldOpts = [];
    foreach ($old['options'] as $o) {
        if ((int)$o['id']) {
            $oldOpts[(int)$o['id']] = $o;
        }
    }
    $posted = is_array($_POST['opt'] ?? null) ? $_POST['opt'] : [];
    foreach ($posted as $key => $o) {
        $key = preg_replace('/[^a-z0-9]/i', '', (string)$key);
        $oid = (int)($o['id'] ?? 0);
        $q['options'][$key] = [
            'id' => isset($oldOpts[$oid]) ? $oid : 0,
            'body' => trim((string)($o['body'] ?? '')),
            'image' => isset($oldOpts[$oid]) ? $oldOpts[$oid]['image'] : null,
            'image_alt' => mb_substr(trim((string)($o['alt'] ?? '')), 0, 180),
            'correct' => !empty($o['correct']) ? 1 : 0,
            'remove_image' => !empty($o['remove_image']),
            'has_upload' => file_from('opt_img', $key) !== null,
        ];
    }
    if ($type === 'tf') {
        // Prawda/fałsz: zawsze dwie odpowiedzi o stałej treści.
        $tfCorrect = post('tf') === 'f' ? 'f' : 'p';
        $existing = array_values(array_filter($q['options'], fn ($o) => $o['id']));
        $q['options'] = [
            'p' => ['id' => $existing[0]['id'] ?? 0, 'body' => 'Prawda', 'image' => null, 'image_alt' => '', 'correct' => $tfCorrect === 'p' ? 1 : 0],
            'f' => ['id' => $existing[1]['id'] ?? 0, 'body' => 'Fałsz', 'image' => null, 'image_alt' => '', 'correct' => $tfCorrect === 'f' ? 1 : 0],
        ];
    } elseif ($type === 'short') {
        if ($q['accepted'] === '') {
            $errors[] = 'Wpisz co najmniej jedną poprawną odpowiedź (każdą w osobnym wierszu).';
        }
    } else {
        // Puste wiersze (bez tekstu i bez obrazka) pomijamy.
        $q['options'] = array_filter($q['options'], fn ($o) => $o['body'] !== '' || ($o['image'] && !$o['remove_image']) || $o['has_upload']);
        $correct = count(array_filter($q['options'], fn ($o) => $o['correct']));
        if (count($q['options']) < 2) {
            $errors[] = 'Dodaj co najmniej dwie odpowiedzi do wyboru.';
        }
        if ($type === 'single' && $correct !== 1) {
            $errors[] = 'W pytaniu jednokrotnego wyboru zaznacz dokładnie jedną poprawną odpowiedź.';
        }
        if ($type === 'multi' && $correct < 1) {
            $errors[] = 'Zaznacz co najmniej jedną poprawną odpowiedź.';
        }
    }
    if ($errors) {
        return [$q + ['options' => $q['options']], $errors];
    }

    // Obrazy zapisujemy dopiero, gdy reszta formularza jest poprawna.
    $toDelete = [];
    try {
        if (post('remove_image') && $q['image']) {
            $toDelete[] = $q['image'];
            $q['image'] = null;
        }
        if ($f = file_from('image')) {
            if ($q['image']) {
                $toDelete[] = $q['image'];
            }
            $q['image'] = save_image($f);
        }
        foreach ($q['options'] as $key => &$o) {
            if (!empty($o['remove_image']) && $o['image']) {
                $toDelete[] = $o['image'];
                $o['image'] = null;
            }
            if ($type !== 'tf' && $type !== 'short' && ($f = file_from('opt_img', (string)$key))) {
                if ($o['image']) {
                    $toDelete[] = $o['image'];
                }
                $o['image'] = save_image($f);
            }
        }
        unset($o);
    } catch (RuntimeException $e) {
        return [$q, ['Zdjęcie: ' . $e->getMessage()]];
    }

    $now = time();
    $row = [
        'category_id' => $q['category_id'], 'type' => $q['type'], 'body' => $q['body'],
        'image' => $q['image'], 'image_alt' => $q['image_alt'], 'points' => $q['points'],
        'difficulty' => $q['difficulty'], 'partial' => $q['partial'],
        'accepted' => $q['type'] === 'short' ? $q['accepted'] : null,
        'explanation' => $q['explanation'], 'status' => $q['status'], 'updated_at' => $now,
    ];
    tx(function () use (&$q, $row, $now, $oldOpts) {
        if ($q['id']) {
            update('questions', $row, 'id = ?', [$q['id']]);
        } else {
            $q['id'] = insert('questions', $row + ['created_at' => $now, 'created_by' => staff()['id']]);
        }
        $keep = [];
        $pos = 0;
        if ($q['type'] !== 'short') {
            foreach ($q['options'] as &$o) {
                $data = [
                    'question_id' => $q['id'], 'body' => $o['body'], 'image' => $o['image'],
                    'image_alt' => $o['image_alt'], 'correct' => $o['correct'], 'position' => ++$pos,
                ];
                if ($o['id']) {
                    update('options', $data, 'id = ?', [$o['id']]);
                } else {
                    $o['id'] = insert('options', $data);
                }
                $keep[] = (int)$o['id'];
            }
            unset($o);
        }
        foreach ($oldOpts as $oid => $o) {
            if (!in_array($oid, $keep, true)) {
                q('DELETE FROM options WHERE id = ?', [$oid]);
            }
        }
        $stage = (int)post('add_stage');
        if ($stage && !val('SELECT 1 FROM stage_questions WHERE stage_id = ? AND question_id = ?', [$stage, $q['id']])) {
            $max = (int)val('SELECT COALESCE(MAX(position), 0) FROM stage_questions WHERE stage_id = ?', [$stage]);
            insert('stage_questions', ['stage_id' => $stage, 'question_id' => $q['id'], 'position' => $max + 1]);
        }
    });
    foreach ($oldOpts as $oid => $o) {
        if ($o['image'] && !in_array($o['image'], array_column($q['options'], 'image'), true)) {
            $toDelete[] = $o['image'];
        }
    }
    foreach (array_unique($toDelete) as $img) {
        delete_image($img);
    }
    // Zmiana klucza po teście: przeliczamy punkty zakończonych podejść z tym pytaniem.
    foreach (all('SELECT DISTINCT a.id FROM attempts a JOIN answers r ON r.attempt_id = a.id WHERE r.question_id = ? AND a.finished_at IS NOT NULL', [$q['id']]) as $r) {
        score_attempt((int)$r['id']);
    }
    return [load_question((int)$q['id']), []];
}

function route_question_preview(): void
{
    $q = load_question((int)get('id'));
    if (!$q) {
        not_found('Nie ma takiego pytania.');
    }
    view('admin/question_preview', ['q' => $q, 'cats' => categories()]);
}

function route_question_copy(): void
{
    $q = load_question((int)post('id'));
    if (!$q) {
        not_found();
    }
    $now = time();
    $id = tx(function () use ($q, $now) {
        $id = insert('questions', [
            'category_id' => $q['category_id'], 'type' => $q['type'], 'body' => $q['body'],
            'image' => $q['image'], 'image_alt' => $q['image_alt'], 'points' => $q['points'],
            'difficulty' => $q['difficulty'], 'partial' => $q['partial'], 'accepted' => $q['accepted'],
            'explanation' => $q['explanation'], 'status' => 'draft', 'created_by' => staff()['id'],
            'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach ($q['options'] as $o) {
            insert('options', [
                'question_id' => $id, 'body' => $o['body'], 'image' => $o['image'], 'image_alt' => $o['image_alt'],
                'correct' => $o['correct'], 'position' => $o['position'],
            ]);
        }
        return $id;
    });
    flash('ok', 'Utworzono kopię pytania jako szkic. Zmień w niej, co trzeba.');
    redirect('admin/pytanie', ['id' => $id]);
}

function route_question_delete(): void
{
    $q = load_question((int)post('id'));
    if (!$q) {
        not_found();
    }
    if (question_used((int)$q['id'])) {
        update('questions', ['status' => 'archived', 'updated_at' => time()], 'id = ?', [$q['id']]);
        flash('info', 'Na to pytanie odpowiadały już drużyny, więc trafiło do archiwum zamiast zostać usunięte. Wyniki się nie zmieniły.');
    } else {
        q('DELETE FROM questions WHERE id = ?', [$q['id']]);
        delete_image($q['image']);
        foreach ($q['options'] as $o) {
            delete_image($o['image']);
        }
        flash('ok', 'Pytanie zostało usunięte.');
    }
    redirect('admin/pytania');
}

function route_categories(): void
{
    if (!is_post()) {
        redirect('admin/pytania');
    }
    $action = post('action');
    if ($action === 'add' && post('name') !== '') {
        $max = (int)val('SELECT COALESCE(MAX(position), 0) FROM categories');
        insert('categories', ['name' => mb_substr(post('name'), 0, 120), 'position' => $max + 1]);
        flash('ok', 'Dodano kategorię.');
    } elseif ($action === 'rename' && post('name') !== '') {
        update('categories', ['name' => mb_substr(post('name'), 0, 120)], 'id = ?', [(int)post('id')]);
        flash('ok', 'Zmieniono nazwę kategorii.');
    } elseif ($action === 'delete') {
        if ((int)val('SELECT COUNT(*) FROM questions WHERE category_id = ?', [(int)post('id')])) {
            flash('error', 'Kategoria ma pytania. Przenieś je najpierw do innej kategorii.');
        } else {
            q('DELETE FROM categories WHERE id = ?', [(int)post('id')]);
            flash('ok', 'Usunięto kategorię.');
        }
    }
    redirect('admin/pytania');
}

// ---------- Import i eksport CSV ----------

const CSV_QUESTION_HEADER = ['kategoria', 'typ', 'punkty', 'trudnosc', 'tresc', 'odp_A', 'odp_B', 'odp_C', 'odp_D', 'odp_E', 'odp_F', 'poprawne', 'wyjasnienie'];

function route_questions_template(): void
{
    csv_download('wzor-pytan-chipset.csv', CSV_QUESTION_HEADER, [
        ['2', 'J', '1', '1', 'Który adres internetowy najpewniej prowadzi do prawdziwej strony banku?', 'https://pko-bank-logowanie.top', 'https://www.pkobp.pl', 'http://pkobp.pl.secure-login.net', 'https://pkobp-pl.com', '', '', 'B', 'Liczy się domena główna tuż przed pierwszym ukośnikiem.'],
        ['3', 'W', '2', '2', 'Które hasła są silne? Zaznacz wszystkie poprawne.', 'Kasia2012', 'Rower!Zielony!Most!41', 'qwerty123', 'trzy-losowe-slowa-i-7', '', '', 'B,D', ''],
        ['6', 'PF', '1', '1', 'Aktualizacje systemu łatają luki bezpieczeństwa.', '', '', '', '', '', '', 'P', ''],
        ['1', 'K', '1', '3', 'Jak nazywa się sfałszowane nagranie wideo, w którym AI podmienia twarz lub głos?', '', '', '', '', '', '', 'deepfake|deep fake', ''],
    ]);
}

function route_questions_export(): void
{
    $cats = categories();
    $catPos = array_flip(array_keys($cats));
    $rows = [];
    $ids = array_map('intval', array_column(all("SELECT id FROM questions WHERE status <> 'archived' ORDER BY category_id, id"), 'id'));
    foreach (questions_with_options($ids) as $q) {
        $types = ['single' => 'J', 'multi' => 'W', 'tf' => 'PF', 'short' => 'K'];
        $opts = array_values($q['options']);
        $letters = [];
        $cells = array_fill(0, 6, '');
        foreach ($opts as $i => $o) {
            if ($i < 6) {
                $cells[$i] = $o['body'];
                if ((int)$o['correct']) {
                    $letters[] = chr(65 + $i);
                }
            }
        }
        $correct = $q['type'] === 'short' ? str_replace("\n", '|', (string)$q['accepted'])
            : ($q['type'] === 'tf' ? (($opts[0]['correct'] ?? 0) ? 'P' : 'F') : implode(',', $letters));
        if ($q['type'] === 'tf' || $q['type'] === 'short') {
            $cells = array_fill(0, 6, '');
        }
        $rows[] = array_merge(
            [$q['category_id'] ? ($catPos[(int)$q['category_id']] ?? 0) + 1 : '', $types[$q['type']], pts($q['points']), $q['difficulty'], $q['body']],
            $cells,
            [$correct, (string)$q['explanation']]
        );
    }
    csv_download('pytania-chipset-' . date('Y-m-d') . '.csv', CSV_QUESTION_HEADER, $rows);
}

function route_questions_import(): void
{
    $report = null;
    if (is_post()) {
        $content = '';
        if ($f = file_from('file')) {
            $content = (string)file_get_contents($f['tmp_name']);
        } elseif (post('text') !== '') {
            $content = post('text');
        }
        $report = $content === '' ? ['added' => 0, 'errors' => ['Wybierz plik CSV albo wklej pytania w pole tekstowe.']] : questions_import_csv($content, post('status') === 'ready' ? 'ready' : 'draft', (int)post('stage'));
        if ($report['added']) {
            flash('ok', 'Zaimportowano ' . plural($report['added'], 'pytanie', 'pytania', 'pytań') . '.');
        }
    }
    view('admin/questions_import', ['report' => $report, 'stages' => all('SELECT id, name FROM stages ORDER BY position, id')]);
}

function questions_import_csv(string $content, string $status, int $stageId): array
{
    $rows = csv_parse($content);
    $cats = categories();
    $catIds = array_keys($cats);
    $errors = [];
    $added = 0;
    $now = time();
    if ($rows && mb_strtolower($rows[0][0] ?? '') === 'kategoria') {
        array_shift($rows);
        $offset = 2;
    } else {
        $offset = 1;
    }
    $typeMap = [
        'j' => 'single', 'single' => 'single', 'jednokrotny' => 'single',
        'w' => 'multi', 'multi' => 'multi', 'wielokrotny' => 'multi',
        'pf' => 'tf', 'tf' => 'tf', 'prawda/fałsz' => 'tf', 'prawda/falsz' => 'tf',
        'k' => 'short', 'short' => 'short', 'krótka' => 'short', 'krotka' => 'short',
    ];
    foreach ($rows as $i => $r) {
        $line = $i + $offset;
        $r = array_pad($r, 13, '');
        [$cat, $type, $points, $diff, $body] = array_slice($r, 0, 5);
        $opts = array_slice($r, 5, 6);
        $correct = $r[11];
        $expl = $r[12];
        $type = $typeMap[mb_strtolower($type)] ?? null;
        if (!$type) {
            $errors[] = "Wiersz $line: nieznany typ pytania (użyj J, W, PF albo K).";
            continue;
        }
        if ($body === '') {
            $errors[] = "Wiersz $line: brak treści pytania.";
            continue;
        }
        $catId = null;
        if (ctype_digit($cat) && isset($catIds[(int)$cat - 1])) {
            $catId = $catIds[(int)$cat - 1];
        } elseif ($cat !== '') {
            foreach ($cats as $c) {
                if (str_starts_with(mb_strtolower($c['name']), mb_strtolower($cat))) {
                    $catId = (int)$c['id'];
                    break;
                }
            }
        }
        $options = [];
        $accepted = null;
        if ($type === 'tf') {
            $isTrue = in_array(mb_strtolower($correct), ['p', 'prawda', 'true', '1', 't'], true);
            $options = [['Prawda', $isTrue], ['Fałsz', !$isTrue]];
        } elseif ($type === 'short') {
            $accepted = trim(str_replace('|', "\n", $correct));
            if ($accepted === '') {
                $errors[] = "Wiersz $line: brak poprawnej odpowiedzi w kolumnie „poprawne”.";
                continue;
            }
        } else {
            $letters = array_filter(array_map(fn ($x) => mb_strtoupper(trim($x)), preg_split('/[,; ]+/', $correct)));
            foreach ($opts as $j => $text) {
                if ($text !== '') {
                    $options[] = [$text, in_array(chr(65 + $j), $letters, true)];
                }
            }
            $nCorrect = count(array_filter($options, fn ($o) => $o[1]));
            if (count($options) < 2 || $nCorrect < 1 || ($type === 'single' && $nCorrect !== 1)) {
                $errors[] = "Wiersz $line: sprawdź odpowiedzi i kolumnę „poprawne” (np. B albo A,C).";
                continue;
            }
        }
        tx(function () use ($catId, $type, $points, $diff, $body, $accepted, $expl, $status, $now, $options, $stageId, &$added) {
            $qid = insert('questions', [
                'category_id' => $catId, 'type' => $type, 'body' => $body,
                'points' => parse_num($points) ?: 1, 'difficulty' => max(1, min(3, (int)$diff ?: 2)),
                'partial' => 0, 'accepted' => $accepted, 'explanation' => $expl !== '' ? $expl : null,
                'status' => $status, 'created_by' => staff()['id'], 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($options as $k => [$text, $ok]) {
                insert('options', ['question_id' => $qid, 'body' => $text, 'correct' => $ok ? 1 : 0, 'position' => $k + 1]);
            }
            if ($stageId) {
                $max = (int)val('SELECT COALESCE(MAX(position), 0) FROM stage_questions WHERE stage_id = ?', [$stageId]);
                insert('stage_questions', ['stage_id' => $stageId, 'question_id' => $qid, 'position' => $max + 1]);
            }
            $added++;
        });
    }
    return ['added' => $added, 'errors' => $errors];
}

// Statystyki pytań w etapie: ile drużyn odpowiedziało poprawnie.
function route_question_stats(): void
{
    $stages = all("SELECT * FROM stages ORDER BY position, id");
    $sid = (int)get('etap') ?: (int)($stages[0]['id'] ?? 0);
    $s = one('SELECT * FROM stages WHERE id = ?', [$sid]);
    $rows = [];
    $finished = 0;
    if ($s) {
        finish_expired($sid);
        $finished = (int)val('SELECT COUNT(*) FROM attempts WHERE stage_id = ? AND finished_at IS NOT NULL', [$sid]);
        $ids = stage_question_ids($sid);
        $qs = questions_with_options($ids);
        $stat = [];
        foreach (all('SELECT r.question_id, r.points, r.override_points FROM answers r JOIN attempts a ON a.id = r.attempt_id
                      WHERE a.stage_id = ? AND a.finished_at IS NOT NULL', [$sid]) as $r) {
            $p = $r['override_points'] !== null ? (float)$r['override_points'] : (float)$r['points'];
            $qid = (int)$r['question_id'];
            $stat[$qid]['n'] = ($stat[$qid]['n'] ?? 0) + 1;
            $stat[$qid]['sum'] = ($stat[$qid]['sum'] ?? 0) + $p;
            $stat[$qid]['full'] = ($stat[$qid]['full'] ?? 0) + (isset($qs[$qid]) && $p >= (float)$qs[$qid]['points'] ? 1 : 0);
        }
        foreach ($ids as $qid) {
            if (!isset($qs[$qid])) {
                continue;
            }
            $st = $stat[$qid] ?? ['n' => 0, 'sum' => 0, 'full' => 0];
            $rows[] = [
                'q' => $qs[$qid], 'answered' => $st['n'],
                'correct_pct' => $finished ? round(100 * $st['full'] / $finished) : null,
                'avg' => $finished ? $st['sum'] / $finished : null,
            ];
        }
        usort($rows, fn ($a, $b) => ($a['correct_pct'] ?? 101) <=> ($b['correct_pct'] ?? 101));
    }
    view('admin/question_stats', ['stages' => $stages, 's' => $s, 'rows' => $rows, 'finished' => $finished, 'cats' => categories()]);
}
