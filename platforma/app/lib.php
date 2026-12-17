<?php
// Funkcje pomocnicze: zapytania, widoki, bezpieczeństwo formularzy, logowanie, obrazy.
declare(strict_types=1);

// ---------- Baza danych ----------

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row ?: null;
}

function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function val(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($data));
    return (int)db()->lastInsertId();
}

function update(string $table, array $data, string $where, array $params = []): int
{
    $set = implode(', ', array_map(fn ($c) => "$c = ?", array_keys($data)));
    return q("UPDATE $table SET $set WHERE $where", array_merge(array_values($data), $params))->rowCount();
}

function in_list(array $ids): string
{
    return $ids ? implode(',', array_fill(0, count($ids), '?')) : 'NULL';
}

function tx(callable $fn)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (all('SELECT k, v FROM settings') as $r) {
            $cache[$r['k']] = $r['v'];
        }
    }
    return $cache[$key] ?? $default;
}

function set_setting(string $key, ?string $value): void
{
    if (update('settings', ['v' => $value], 'k = ?', [$key]) === 0) {
        insert('settings', ['k' => $key, 'v' => $value]);
    }
}

// ---------- HTTP i widoki ----------

function h($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $route = '', array $params = []): string
{
    $q = $route !== '' ? ['r' => $route] + $params : $params;
    // Adres katalogu, nie index.php: strona konkursu przekierowuje stare adresy index.php (.htaccess).
    return './' . ($q ? '?' . http_build_query($q) : '');
}

function asset(string $path): string
{
    $file = ROOT_DIR . '/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : APP_VERSION;
    return 'assets/' . $path . '?v=' . $v;
}

function upload_url(?string $path): string
{
    return $path ? h($path) : '';
}

function redirect(string $route = '', array $params = []): void
{
    header('Location: ' . url($route, $params));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, $default = '')
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function get(string $key, $default = '')
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_in(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    return is_array($data) ? $data : [];
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// Renderuje widok z katalogu app/views w wybranym układzie strony.
function view(string $__view, array $__vars = [], string $__layout = 'layout'): void
{
    extract($__vars, EXTR_SKIP);
    ob_start();
    require APP_DIR . '/views/' . $__view . '.php';
    $content = ob_get_clean();
    if ($__layout === '') {
        echo $content;
        return;
    }
    require APP_DIR . '/views/' . $__layout . '.php';
}

function partial(string $__view, array $__vars = []): void
{
    extract($__vars, EXTR_SKIP);
    require APP_DIR . '/views/' . $__view . '.php';
}

function not_found(string $msg = 'Nie ma takiej strony.'): void
{
    http_response_code(404);
    view('message', ['title' => 'Nie znaleziono', 'message' => $msg]);
    exit;
}

function forbidden(string $msg = 'Nie masz dostępu do tej strony.'): void
{
    http_response_code(403);
    view('message', ['title' => 'Brak dostępu', 'message' => $msg]);
    exit;
}

// ---------- Ochrona formularzy (CSRF) ----------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">';
}

function check_csrf(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || isset($_SERVER['HTTP_X_CSRF'])) {
            json_out(['ok' => false, 'error' => 'session'], 419);
        }
        http_response_code(419);
        view('message', ['title' => 'Sesja wygasła', 'message' => 'Formularz był otwarty zbyt długo albo sesja wygasła. Wróć, odśwież stronę i spróbuj jeszcze raz.']);
        exit;
    }
}

// ---------- Konta i role ----------

function staff(): ?array
{
    static $u = false;
    if ($u === false) {
        $id = $_SESSION['staff_id'] ?? null;
        $u = $id ? one('SELECT * FROM users WHERE id = ? AND active = 1', [$id]) : null;
    }
    return $u;
}

function team(): ?array
{
    static $t = false;
    if ($t === false) {
        $t = null;
        $id = $_SESSION['team_id'] ?? null;
        if ($id) {
            $row = one('SELECT * FROM teams WHERE id = ? AND active = 1', [$id]);
            // Jedna aktywna sesja na drużynę: nowsze logowanie wylogowuje starsze.
            if ($row && hash_equals((string)$row['session_token'], (string)($_SESSION['team_token'] ?? ''))) {
                $t = $row;
            } else {
                unset($_SESSION['team_id'], $_SESSION['team_token']);
                if ($row) {
                    $_SESSION['kicked'] = true;
                }
            }
        }
    }
    return $t;
}

function is_admin(): bool
{
    return (staff()['role'] ?? '') === 'admin';
}

function require_staff(bool $adminOnly = false): array
{
    $u = staff();
    if (!$u) {
        flash('info', 'Zaloguj się, aby przejść dalej.');
        redirect('login');
    }
    if ($adminOnly && $u['role'] !== 'admin') {
        forbidden('Ta część panelu jest dostępna tylko dla administratora.');
    }
    return $u;
}

function require_team(): array
{
    $t = team();
    if (!$t) {
        if (!empty($_SESSION['kicked'])) {
            unset($_SESSION['kicked']);
            flash('error', 'Na konto drużyny zalogowano się na innym komputerze, więc ta sesja została zamknięta.');
        }
        redirect('login');
    }
    return $t;
}

function role_name(string $role): string
{
    return ['admin' => 'Administrator', 'komisja' => 'Komisja konkursowa'][$role] ?? $role;
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64);
}

// Hasła dla drużyn: bez liter i cyfr, które łatwo pomylić (l, 1, O, 0).
function random_password(int $len = 8): string
{
    $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

function random_code(int $len = 6): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

// ---------- Formatowanie ----------

function fmt_dt(?int $ts, bool $withSeconds = false): string
{
    return $ts ? date($withSeconds ? 'd.m.Y H:i:s' : 'd.m.Y H:i', $ts) : '–';
}

function fmt_time(?int $ts): string
{
    return $ts ? date('H:i:s', $ts) : '–';
}

function fmt_dur(?int $sec): string
{
    if ($sec === null) {
        return '–';
    }
    $sec = max(0, $sec);
    return sprintf('%d:%02d', intdiv($sec, 60), $sec % 60);
}

function pts($v): string
{
    if ($v === null || $v === '') {
        return '–';
    }
    $s = number_format((float)$v, 2, ',', '');
    return rtrim(rtrim($s, '0'), ',');
}

function parse_num($v): ?float
{
    $v = str_replace([',', ' '], ['.', ''], trim((string)$v));
    return is_numeric($v) ? round((float)$v, 2) : null;
}

// Pole formularza datetime-local <-> znacznik czasu.
function dt_input(?int $ts): string
{
    return $ts ? date('Y-m-d\TH:i', $ts) : '';
}

function parse_dt(string $v): ?int
{
    if ($v === '') {
        return null;
    }
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $v) ?: DateTime::createFromFormat('Y-m-d H:i', $v);
    return $d ? $d->getTimestamp() : null;
}

function plural(int $n, string $one, string $few, string $many): string
{
    if ($n === 1) {
        return "$n $one";
    }
    $d = $n % 10;
    $dd = $n % 100;
    return "$n " . (($d >= 2 && $d <= 4 && ($dd < 12 || $dd > 14)) ? $few : $many);
}

const QUESTION_TYPES = [
    'single' => 'Jednokrotny wybór',
    'multi'  => 'Wielokrotny wybór',
    'tf'     => 'Prawda / fałsz',
    'short'  => 'Krótka odpowiedź',
];

const DIFFICULTY = [1 => 'łatwe', 2 => 'średnie', 3 => 'trudne'];

const QUESTION_STATUS = ['draft' => 'Szkic', 'ready' => 'Zatwierdzone', 'archived' => 'W archiwum'];

// ---------- Obrazy ----------

// Zapisuje wgrany obraz: sprawdza typ, zmniejsza do 1600 px i zapisuje od nowa
// (usuwa przy tym metadane EXIF i ewentualny ukryty kod). Zwraca ścieżkę względną.
function save_image(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $map = [
            UPLOAD_ERR_INI_SIZE  => 'Plik jest większy, niż pozwala serwer.',
            UPLOAD_ERR_FORM_SIZE => 'Plik jest za duży.',
            UPLOAD_ERR_PARTIAL   => 'Plik wgrał się tylko częściowo. Spróbuj ponownie.',
        ];
        throw new RuntimeException($map[$file['error']] ?? 'Nie udało się wgrać pliku.');
    }
    $max = (int)cfg('upload_max_mb') * 1024 * 1024;
    if ($file['size'] > $max) {
        throw new RuntimeException('Zdjęcie może mieć najwyżej ' . cfg('upload_max_mb') . ' MB.');
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('To nie jest obraz JPG, PNG, GIF ani WebP.');
    }
    $dir = 'uploads/' . date('Y');
    if (!is_dir(ROOT_DIR . '/' . $dir)) {
        mkdir(ROOT_DIR . '/' . $dir, 0775, true);
    }
    $name = bin2hex(random_bytes(8));
    $ext = $types[$info[2]];

    if (function_exists('imagecreatetruecolor')) {
        [$w, $h] = $info;
        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file['tmp_name']),
            IMAGETYPE_PNG  => @imagecreatefrompng($file['tmp_name']),
            IMAGETYPE_GIF  => @imagecreatefromgif($file['tmp_name']),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : false,
        };
        if ($src) {
            if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $exif = @exif_read_data($file['tmp_name']);
                $rot = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
                if ($rot) {
                    $src = imagerotate($src, $rot, 0);
                    [$w, $h] = [imagesx($src), imagesy($src)];
                }
            }
            $scale = min(1, 1600 / max($w, $h));
            $nw = max(1, (int)round($w * $scale));
            $nh = max(1, (int)round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            $keepAlpha = in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true);
            if ($keepAlpha) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            }
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            // Zrzuty ekranu i schematy zostają w PNG (ostre litery), zdjęcia w JPG.
            $ext = $keepAlpha ? 'png' : 'jpg';
            $path = "$dir/$name.$ext";
            $ok = $keepAlpha ? imagepng($dst, ROOT_DIR . '/' . $path, 7) : imagejpeg($dst, ROOT_DIR . '/' . $path, 86);
            imagedestroy($src);
            imagedestroy($dst);
            if ($ok) {
                return $path;
            }
        }
    }
    // Serwer bez biblioteki GD: zapisujemy oryginał (typ już sprawdzony).
    $path = "$dir/$name.$ext";
    if (!move_uploaded_file($file['tmp_name'], ROOT_DIR . '/' . $path) && !copy($file['tmp_name'], ROOT_DIR . '/' . $path)) {
        throw new RuntimeException('Nie udało się zapisać pliku na serwerze. Sprawdź uprawnienia katalogu uploads.');
    }
    return $path;
}

function delete_image(?string $path): void
{
    if ($path && str_starts_with($path, 'uploads/') && !str_contains($path, '..')) {
        // Obraz może być używany przez kopię pytania, więc kasujemy tylko nieużywane.
        $used = (int)val('SELECT COUNT(*) FROM questions WHERE image = ?', [$path])
              + (int)val('SELECT COUNT(*) FROM options WHERE image = ?', [$path]);
        if ($used === 0 && is_file(ROOT_DIR . '/' . $path)) {
            @unlink(ROOT_DIR . '/' . $path);
        }
    }
}

// Pojedynczy plik z tablicy $_FILES['pole'][...][klucz].
function file_from(string $field, ?string $key = null): ?array
{
    if (!isset($_FILES[$field])) {
        return null;
    }
    $f = $_FILES[$field];
    if ($key === null) {
        return ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? null : $f;
    }
    if (!isset($f['error'][$key]) || $f['error'][$key] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    return [
        'name' => $f['name'][$key], 'type' => $f['type'][$key], 'tmp_name' => $f['tmp_name'][$key],
        'error' => $f['error'][$key], 'size' => $f['size'][$key],
    ];
}

// ---------- CSV (Excel w polskiej wersji używa średnika) ----------

function csv_download(string $filename, array $header, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header, ';', '"', '');
    foreach ($rows as $r) {
        fputcsv($out, $r, ';', '"', '');
    }
    fclose($out);
    exit;
}

function csv_parse(string $content): array
{
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    if (!mb_check_encoding($content, 'UTF-8')) {
        $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1250');
    }
    $first = strtok($content, "\n");
    $delim = substr_count((string)$first, ';') >= substr_count((string)$first, ',') ? ';' : ',';
    if (substr_count((string)$first, "\t") > substr_count((string)$first, $delim)) {
        $delim = "\t";
    }
    $rows = [];
    $fh = fopen('php://temp', 'r+');
    fwrite($fh, $content);
    rewind($fh);
    while (($r = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
        if ($r === [null] || implode('', array_map('trim', $r)) === '') {
            continue;
        }
        $rows[] = array_map(fn ($c) => trim((string)$c), $r);
    }
    fclose($fh);
    return $rows;
}

// Treść pytania: znaki nowej linii, **pogrubienie** i `kod` (np. polecenia, adresy).
function fmt_body(?string $s): string
{
    $html = h((string)$s);
    $html = preg_replace('/`([^`\n]+)`/', '<code>$1</code>', $html);
    $html = preg_replace('/\*\*([^*\n]+)\*\*/', '<strong>$1</strong>', $html);
    return nl2br($html, false);
}

// Skrót treści do list (bez znaczników ** i `).
function plain_body(?string $s, int $width = 160): string
{
    $t = preg_replace('/\s+/u', ' ', str_replace(['**', '`'], '', (string)$s));
    return mb_strimwidth(trim($t), 0, $width, '…');
}

function norm_text(string $s): string
{
    $s = mb_strtolower(trim($s));
    return preg_replace('/\s+/u', ' ', $s);
}
