<?php
// Drużyny: lista, edycja, import z formularza zgłoszeniowego (CSV), hasła i karty logowania.
declare(strict_types=1);

const TEAM_FIELDS = [
    'name' => 'Nazwa drużyny',
    'school' => 'Szkoła',
    'city' => 'Miejscowość',
    'guardian_name' => 'Opiekun',
    'guardian_email' => 'E-mail opiekuna',
    'guardian_phone' => 'Telefon opiekuna',
    'member1' => 'Uczeń 1',
    'member2' => 'Uczeń 2',
    'consent' => 'Zgody rodziców',
];

function route_teams(): void
{
    finish_expired();
    $search = get('szukaj');
    $p = [];
    $where = '1 = 1';
    if ($search !== '') {
        $where = '(LOWER(name) LIKE ? OR LOWER(school) LIKE ? OR LOWER(city) LIKE ? OR LOWER(login) LIKE ? OR LOWER(member1) LIKE ? OR LOWER(member2) LIKE ?)';
        $p = array_fill(0, 6, '%' . mb_strtolower($search) . '%');
    }
    $teams = all("SELECT * FROM teams WHERE $where ORDER BY school, name", $p);
    $att = [];
    foreach (all('SELECT a.team_id, s.name, a.finished_at FROM attempts a JOIN stages s ON s.id = a.stage_id ORDER BY a.id') as $r) {
        $att[(int)$r['team_id']][] = $r;
    }
    view('admin/teams', [
        'teams' => $teams, 'search' => $search, 'att' => $att,
        'schools' => (int)val('SELECT COUNT(DISTINCT LOWER(school)) FROM teams WHERE active = 1'),
        'noPass' => (int)val('SELECT COUNT(*) FROM teams WHERE password_hash IS NULL AND active = 1'),
    ]);
}

function next_team_login(): string
{
    $prefix = setting('login_prefix', 'chipset');
    $n = (int)val('SELECT COUNT(*) FROM teams') + 1;
    do {
        $login = sprintf('%s%03d', $prefix, $n++);
    } while (val('SELECT 1 FROM teams WHERE LOWER(login) = ?', [$login]));
    return $login;
}

function route_team_edit(): void
{
    $id = (int)get('id');
    $t = $id ? one('SELECT * FROM teams WHERE id = ?', [$id]) : array_fill_keys(array_keys(TEAM_FIELDS), '') + ['id' => 0, 'login' => '', 'notes' => '', 'active' => 1, 'consent' => 0];
    if (!$t) {
        not_found('Nie ma takiej drużyny.');
    }
    $errors = [];
    if (is_post()) {
        if (post('action') === 'delete' && $id) {
            if (val('SELECT 1 FROM attempts WHERE team_id = ?', [$id])) {
                update('teams', ['active' => 0, 'session_token' => null], 'id = ?', [$id]);
                flash('info', 'Drużyna rozwiązywała już test, więc została wyłączona zamiast usunięta. Jej wyniki zostały w bazie.');
            } else {
                q('DELETE FROM teams WHERE id = ?', [$id]);
                flash('ok', 'Drużyna została usunięta.');
            }
            redirect('admin/druzyny');
        }
        foreach (array_keys(TEAM_FIELDS) as $k) {
            $t[$k] = $k === 'consent' ? (post('consent') ? 1 : 0) : mb_substr(post($k), 0, 190);
        }
        $t['notes'] = post('notes');
        $t['active'] = post('active') ? 1 : 0;
        $t['login'] = mb_strtolower(post('login'));
        if ($t['school'] === '') {
            $errors[] = 'Wpisz nazwę szkoły.';
        }
        if ($t['guardian_email'] !== '' && !filter_var($t['guardian_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adres e-mail opiekuna wygląda na niepoprawny.';
        }
        if ($t['login'] === '') {
            $t['login'] = next_team_login();
        } elseif (!preg_match('/^[a-z0-9._-]{3,40}$/', $t['login'])) {
            $errors[] = 'Login może mieć 3–40 znaków: małe litery bez polskich znaków, cyfry, kropkę i myślnik.';
        } elseif (val('SELECT 1 FROM teams WHERE LOWER(login) = ? AND id <> ?', [$t['login'], $id]) || val('SELECT 1 FROM users WHERE LOWER(login) = ?', [$t['login']])) {
            $errors[] = 'Ten login jest już zajęty.';
        }
        if ($t['name'] === '') {
            $t['name'] = team_default_name($t['school']);
        }
        if (!$errors) {
            $row = array_intersect_key($t, TEAM_FIELDS + ['notes' => 1, 'active' => 1, 'login' => 1]);
            if (!$t['active']) {
                $row['session_token'] = null;
            }
            if ($id) {
                update('teams', $row, 'id = ?', [$id]);
                flash('ok', 'Dane drużyny zostały zapisane.');
            } else {
                $id = insert('teams', $row + ['created_at' => time()]);
                flash('ok', 'Drużyna została dodana. Wygeneruj dla niej hasło, aby mogła się zalogować.');
            }
            redirect('admin/druzyna', ['id' => $id]);
        }
    }
    $attempts = $id ? all('SELECT a.*, s.name AS stage_name FROM attempts a JOIN stages s ON s.id = a.stage_id WHERE a.team_id = ? ORDER BY a.id', [$id]) : [];
    view('admin/team_edit', ['t' => $t, 'errors' => $errors, 'attempts' => $attempts]);
}

function team_default_name(string $school): string
{
    $n = (int)val('SELECT COUNT(*) FROM teams WHERE LOWER(school) = ?', [mb_strtolower($school)]) + 1;
    return 'Grupa ' . $n . ' – ' . $school;
}

function platform_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir . '/';
}

// Generuje nowe hasła. Hasła widać tylko raz: na kartach do druku i w pliku CSV.
function route_teams_passwords(): void
{
    if (get('csv') === '1' && !empty($_SESSION['cards'])) {
        $rows = array_map(fn ($c) => [$c['name'], $c['school'], $c['guardian_email'], $c['login'], $c['password']], $_SESSION['cards']);
        csv_download('hasla-druzyn-' . date('Y-m-d-His') . '.csv', ['Drużyna', 'Szkoła', 'E-mail opiekuna', 'Login', 'Hasło'], $rows);
    }
    if (is_post()) {
        $ids = array_map('intval', (array)($_POST['ids'] ?? []));
        if (post('scope') === 'missing') {
            $ids = array_map('intval', array_column(all('SELECT id FROM teams WHERE password_hash IS NULL AND active = 1'), 'id'));
        }
        if (!$ids) {
            flash('error', 'Zaznacz drużyny, dla których mają powstać nowe hasła.');
            redirect('admin/druzyny');
        }
        $cards = [];
        tx(function () use ($ids, &$cards) {
            foreach ($ids as $id) {
                $t = one('SELECT * FROM teams WHERE id = ?', [$id]);
                if (!$t) {
                    continue;
                }
                $pass = random_password();
                update('teams', ['password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'session_token' => null], 'id = ?', [$id]);
                $cards[] = ['name' => $t['name'], 'school' => $t['school'], 'city' => $t['city'], 'guardian_email' => $t['guardian_email'],
                    'member1' => $t['member1'], 'member2' => $t['member2'], 'login' => $t['login'], 'password' => $pass];
            }
        });
        $_SESSION['cards'] = $cards;
        redirect('admin/druzyny/hasla');
    }
    $cards = $_SESSION['cards'] ?? [];
    if (!$cards) {
        flash('info', 'Hasła widać tylko zaraz po wygenerowaniu. Zaznacz drużyny i wygeneruj nowe hasła.');
        redirect('admin/druzyny');
    }
    $first = one("SELECT * FROM stages WHERE kind = 'test' ORDER BY position, opens_at, id");
    view('admin/team_cards', ['cards' => $cards, 'url' => platform_url(), 'first' => $first]);
}

function route_teams_export(): void
{
    $rows = [];
    foreach (all('SELECT * FROM teams ORDER BY school, name') as $t) {
        $rows[] = [$t['login'], $t['name'], $t['school'], $t['city'], $t['guardian_name'], $t['guardian_email'], $t['guardian_phone'],
            $t['member1'], $t['member2'], $t['consent'] ? 'tak' : 'nie', $t['active'] ? 'tak' : 'nie', $t['password_hash'] ? 'tak' : 'nie'];
    }
    csv_download('druzyny-chipset-' . date('Y-m-d') . '.csv',
        ['Login', 'Drużyna', 'Szkoła', 'Miejscowość', 'Opiekun', 'E-mail opiekuna', 'Telefon', 'Uczeń 1', 'Uczeń 2', 'Zgody', 'Aktywna', 'Ma hasło'], $rows);
}

// Zgadywanie kolumn z nagłówków eksportu formularza (Google Forms, Excel).
function guess_team_column(string $header): string
{
    $h = mb_strtolower($header);
    $rules = [
        'guardian_email' => ['e-mail', 'email', 'mail'],
        'guardian_phone' => ['telefon', 'tel.', 'numer tel'],
        'member1' => ['uczeń 1', 'uczen 1', 'uczestnik 1', 'pierwszego ucznia', 'pierwszy uczeń', 'ucznia 1', 'członek 1'],
        'member2' => ['uczeń 2', 'uczen 2', 'uczestnik 2', 'drugiego ucznia', 'drugi uczeń', 'ucznia 2', 'członek 2'],
        'consent' => ['zgod'],
        'city' => ['miejscow', 'miasto', 'gmina'],
        'name' => ['nazwa grupy', 'nazwa drużyny', 'drużyna', 'nazwa zespołu'],
        'school' => ['szkoł', 'szkol', 'placówk'],
        'guardian_name' => ['opiekun', 'nauczyciel'],
    ];
    foreach ($rules as $field => $words) {
        foreach ($words as $w) {
            if (str_contains($h, $w)) {
                return $field;
            }
        }
    }
    return '';
}

function route_teams_import(): void
{
    $step = 'upload';
    $data = $_SESSION['import_rows'] ?? null;
    if (is_post() && post('action') === 'upload') {
        $content = '';
        if ($f = file_from('file')) {
            $content = (string)file_get_contents($f['tmp_name']);
        } elseif (post('text') !== '') {
            $content = post('text');
        }
        $rows = $content !== '' ? csv_parse($content) : [];
        if (count($rows) < 2) {
            flash('error', 'Plik musi mieć wiersz nagłówków i co najmniej jeden wiersz z drużyną.');
            redirect('admin/druzyny/import');
        }
        $_SESSION['import_rows'] = array_slice($rows, 0, 1001);
        redirect('admin/druzyny/import', ['krok' => 'kolumny']);
    }
    if (is_post() && post('action') === 'import' && $data) {
        $map = array_map('strval', (array)($_POST['map'] ?? []));
        $header = array_shift($data);
        $added = 0;
        $skipped = 0;
        $errors = [];
        tx(function () use ($data, $map, &$added, &$skipped, &$errors) {
            foreach ($data as $i => $r) {
                $t = array_fill_keys(array_keys(TEAM_FIELDS), '');
                foreach ($map as $col => $field) {
                    if (isset(TEAM_FIELDS[$field]) && isset($r[(int)$col]) && $t[$field] === '') {
                        $t[$field] = mb_substr($r[(int)$col], 0, 190);
                    }
                }
                if ($t['school'] === '') {
                    $errors[] = 'Wiersz ' . ($i + 2) . ': brak nazwy szkoły, pominięto.';
                    continue;
                }
                $dupe = val('SELECT 1 FROM teams WHERE LOWER(school) = ? AND LOWER(COALESCE(member1, \'\')) = ? AND LOWER(COALESCE(member2, \'\')) = ?',
                    [mb_strtolower($t['school']), mb_strtolower($t['member1']), mb_strtolower($t['member2'])]);
                if ($dupe) {
                    $skipped++;
                    continue;
                }
                $t['consent'] = preg_match('/^(tak|t|yes|1|x|✓|potwierdzam)/iu', (string)$t['consent']) ? 1 : 0;
                if ($t['name'] === '') {
                    $t['name'] = team_default_name($t['school']);
                }
                insert('teams', $t + ['login' => next_team_login(), 'created_at' => time()]);
                $added++;
            }
        });
        unset($_SESSION['import_rows']);
        $msg = 'Zaimportowano ' . plural($added, 'drużynę', 'drużyny', 'drużyn') . '.';
        if ($skipped) {
            $msg .= ' Pominięto ' . plural($skipped, 'drużynę, która już była', 'drużyny, które już były', 'drużyn, które już były') . ' w bazie.';
        }
        flash('ok', $msg . ($added ? ' Teraz wygeneruj im hasła.' : ''));
        foreach (array_slice($errors, 0, 10) as $e) {
            flash('error', $e);
        }
        redirect('admin/druzyny');
    }
    if (get('krok') === 'kolumny' && $data) {
        $step = 'map';
    }
    $header = $data[0] ?? [];
    view('admin/teams_import', [
        'step' => $step, 'header' => $header, 'sample' => array_slice($data ?? [], 1, 5), 'total' => max(0, count($data ?? []) - 1),
        'guess' => array_map('guess_team_column', $header),
    ]);
}
