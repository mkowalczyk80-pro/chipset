<?php
// Logowanie, wylogowanie, pierwsza instalacja, zmiana hasła.
declare(strict_types=1);

function route_home(): void
{
    if (team()) {
        redirect('panel');
    }
    if (staff()) {
        redirect('admin');
    }
    redirect('login');
}

function login_blocked(string $login): bool
{
    $since = time() - 15 * 60;
    $byLogin = (int)val('SELECT COUNT(*) FROM login_failures WHERE ip = ? AND login = ? AND created_at > ?', [client_ip(), $login, $since]);
    $byIp = (int)val('SELECT COUNT(*) FROM login_failures WHERE ip = ? AND created_at > ?', [client_ip(), $since]);
    // Uczniowie z jednej szkoły często mają ten sam adres IP, więc limit na IP jest wysoki.
    return $byLogin >= 8 || $byIp >= 80;
}

function route_login(): void
{
    if (team()) {
        redirect('panel');
    }
    if (staff()) {
        redirect('admin');
    }
    $login = '';
    $error = null;
    if (is_post()) {
        $login = mb_strtolower(post('login'));
        $pass = (string)($_POST['password'] ?? '');
        if (login_blocked($login)) {
            $error = 'Za dużo nieudanych prób logowania. Odczekaj 15 minut albo poproś opiekuna o kontakt z organizatorem.';
        } else {
            $u = one('SELECT * FROM users WHERE LOWER(login) = ? AND active = 1', [$login]);
            if ($u && password_verify($pass, $u['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION = ['staff_id' => (int)$u['id']];
                update('users', ['last_login_at' => time()], 'id = ?', [$u['id']]);
                redirect('admin');
            }
            $t = $u ? null : one('SELECT * FROM teams WHERE LOWER(login) = ? AND active = 1', [$login]);
            if ($t && $t['password_hash'] && password_verify($pass, $t['password_hash'])) {
                session_regenerate_id(true);
                $token = bin2hex(random_bytes(16));
                update('teams', ['session_token' => $token, 'last_login_at' => time()], 'id = ?', [$t['id']]);
                $_SESSION = ['team_id' => (int)$t['id'], 'team_token' => $token];
                redirect('panel');
            }
            insert('login_failures', ['ip' => client_ip(), 'login' => $login, 'created_at' => time()]);
            q('DELETE FROM login_failures WHERE created_at < ?', [time() - 86400]);
            $error = 'Login lub hasło są nieprawidłowe. Sprawdź, czy nie ma literówki, i spróbuj jeszcze raz.';
        }
    }
    view('login', ['login' => $login, 'error' => $error], 'layout_plain');
}

function route_logout(): void
{
    if (is_post()) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('ok', 'Wylogowano.');
    }
    redirect('login');
}

function route_install(): void
{
    if ((int)val('SELECT COUNT(*) FROM users') > 0) {
        redirect('login');
    }
    $errors = [];
    $data = ['name' => '', 'login' => ''];
    if (is_post()) {
        $data = ['name' => post('name'), 'login' => mb_strtolower(post('login'))];
        $pass = (string)($_POST['password'] ?? '');
        if ($data['name'] === '') {
            $errors[] = 'Wpisz imię i nazwisko.';
        }
        if (!preg_match('/^[a-z0-9._@-]{3,60}$/', $data['login'])) {
            $errors[] = 'Login może mieć 3–60 znaków: małe litery, cyfry, kropkę, myślnik, @.';
        }
        if (mb_strlen($pass) < 10) {
            $errors[] = 'Hasło administratora musi mieć co najmniej 10 znaków.';
        }
        if ($pass !== ($_POST['password2'] ?? '')) {
            $errors[] = 'Hasła nie są takie same.';
        }
        if (!$errors) {
            $id = insert('users', [
                'login' => $data['login'], 'name' => $data['name'], 'role' => 'admin',
                'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'created_at' => time(),
            ]);
            session_regenerate_id(true);
            $_SESSION = ['staff_id' => $id];
            flash('ok', 'Konto administratora jest gotowe. Zacznij od dodania pytań i ustawienia etapów.');
            redirect('admin');
        }
    }
    view('install', ['errors' => $errors, 'data' => $data], 'layout_plain');
}

function route_admin_account(): void
{
    $u = staff();
    $errors = [];
    if (is_post()) {
        $old = (string)($_POST['old'] ?? '');
        $new = (string)($_POST['password'] ?? '');
        if (!password_verify($old, $u['password_hash'])) {
            $errors[] = 'Obecne hasło jest nieprawidłowe.';
        }
        if (mb_strlen($new) < 10) {
            $errors[] = 'Nowe hasło musi mieć co najmniej 10 znaków.';
        }
        if ($new !== ($_POST['password2'] ?? '')) {
            $errors[] = 'Nowe hasła nie są takie same.';
        }
        if (!$errors) {
            update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
            flash('ok', 'Hasło zostało zmienione.');
            redirect('admin/konto');
        }
    }
    view('admin/account', ['u' => $u, 'errors' => $errors]);
}
