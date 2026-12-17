<?php
// Platforma konkursowa Chipset: jedyny punkt wejścia. Adresy mają postać index.php?r=trasa.
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");

session_boot();

foreach (glob(APP_DIR . '/routes/*.php') as $file) {
    require $file;
}

// trasa => [funkcja, kto ma dostęp: guest|any|team|staff|admin]
$routes = [
    ''                        => ['route_home', 'any'],
    'login'                   => ['route_login', 'any'],
    'logout'                  => ['route_logout', 'any'],
    'install'                 => ['route_install', 'any'],
    'wyniki'                  => ['route_public_results', 'any'],

    'panel'                   => ['route_team_panel', 'team'],
    'start'                   => ['route_team_start', 'team'],
    'test'                    => ['route_team_test', 'team'],
    'koniec'                  => ['route_team_done', 'team'],
    'api/save'                => ['route_api_save', 'team'],
    'api/event'               => ['route_api_event', 'team'],
    'api/finish'              => ['route_api_finish', 'team'],

    'admin'                   => ['route_admin_home', 'staff'],
    'admin/konto'             => ['route_admin_account', 'staff'],
    'admin/pytania'           => ['route_questions', 'staff'],
    'admin/pytanie'           => ['route_question_edit', 'staff'],
    'admin/pytanie/podglad'   => ['route_question_preview', 'staff'],
    'admin/pytanie/kopiuj'    => ['route_question_copy', 'staff'],
    'admin/pytanie/usun'      => ['route_question_delete', 'staff'],
    'admin/pytania/import'    => ['route_questions_import', 'staff'],
    'admin/pytania/wzor'      => ['route_questions_template', 'staff'],
    'admin/pytania/eksport'   => ['route_questions_export', 'staff'],
    'admin/kategorie'         => ['route_categories', 'staff'],
    'admin/etapy'             => ['route_stages', 'staff'],
    'admin/etap'              => ['route_stage_edit', 'admin'],
    'admin/etap/pytania'      => ['route_stage_questions', 'staff'],
    'admin/etap/usun'         => ['route_stage_delete', 'admin'],
    'admin/druzyny'           => ['route_teams', 'staff'],
    'admin/druzyna'           => ['route_team_edit', 'admin'],
    'admin/druzyny/import'    => ['route_teams_import', 'admin'],
    'admin/druzyny/hasla'     => ['route_teams_passwords', 'admin'],
    'admin/druzyny/eksport'   => ['route_teams_export', 'staff'],
    'admin/monitor'           => ['route_monitor', 'staff'],
    'admin/monitor/dane'      => ['route_monitor_data', 'staff'],
    'admin/wyniki'            => ['route_results', 'staff'],
    'admin/wyniki/eksport'    => ['route_results_export', 'staff'],
    'admin/wyniki/kwalifikuj' => ['route_results_qualify', 'admin'],
    'admin/wyniki/publikuj'   => ['route_results_publish', 'admin'],
    'admin/praktyczne'        => ['route_practical', 'staff'],
    'admin/podejscie'         => ['route_attempt', 'staff'],
    'admin/statystyki'        => ['route_question_stats', 'staff'],
    'admin/uzytkownicy'       => ['route_users', 'admin'],
];

$r = is_string($_GET['r'] ?? null) ? trim($_GET['r'], '/') : '';
if (!isset($routes[$r])) {
    not_found();
}
[$fn, $access] = $routes[$r];

// Pierwsze uruchomienie: brak kont, więc prowadzimy do utworzenia administratora.
if ($r !== 'install' && (int)val('SELECT COUNT(*) FROM users') === 0) {
    redirect('install');
}

if (is_post()) {
    check_csrf();
}
if ($access === 'team') {
    require_team();
} elseif ($access === 'staff') {
    require_staff();
} elseif ($access === 'admin') {
    require_staff(true);
}

try {
    $fn();
} catch (Throwable $e) {
    error_log('[chipset] ' . $e);
    http_response_code(500);
    if (str_starts_with($r, 'api/') || $r === 'admin/monitor/dane') {
        json_out(['ok' => false, 'error' => 'server'], 500);
    }
    view('message', [
        'title' => 'Błąd serwera',
        'message' => cfg('debug') ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')' : 'Coś poszło nie tak po stronie serwera. Spróbuj ponownie za chwilę. Jeśli błąd się powtarza, zapisz godzinę i napisz do organizatora.',
    ]);
}
