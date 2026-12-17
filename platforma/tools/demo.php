<?php
// Dane przykładowe do pokazu i do próby generalnej. Uruchamiane tylko z wiersza poleceń:
//   php tools/demo.php                 pytania, etapy, drużyny (bez wyników)
//   php tools/demo.php --symulacja     dodatkowo rozwiązany I etap (ranking, statystyki)
//   php tools/demo.php --symulacja --dzis   I etap trwa dziś, część drużyn w trakcie (monitor)
// Na serwerze konkursowym NIE uruchamiaj tego skryptu na prawdziwej bazie.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Tylko z wiersza poleceń.');
}
require dirname(__DIR__) . '/app/bootstrap.php';

$args = array_slice($argv, 1);
$simulate = in_array('--symulacja', $args, true);
$today = in_array('--dzis', $args, true);
$adminPass = 'chipset-demo-2027';
const EVENT_TYPES_DEMO = ['hidden' => 1, 'blur' => 1, 'fullscreen_exit' => 1];

if ((int)val('SELECT COUNT(*) FROM questions') > 0 || (int)val('SELECT COUNT(*) FROM teams') > 0) {
    fwrite(STDERR, "Baza ma już pytania lub drużyny. Dane przykładowe dodaje się tylko do pustej bazy.\n");
    exit(1);
}

$now = time();
mt_srand(2027);

// ---------- Konta ----------
if ((int)val('SELECT COUNT(*) FROM users') === 0) {
    insert('users', ['login' => 'admin', 'name' => 'Administrator konkursu', 'role' => 'admin', 'password_hash' => password_hash($adminPass, PASSWORD_DEFAULT), 'created_at' => $now]);
    insert('users', ['login' => 'komisja', 'name' => 'Członek komisji', 'role' => 'komisja', 'password_hash' => password_hash($adminPass, PASSWORD_DEFAULT), 'created_at' => $now]);
    echo "Konta: admin / $adminPass oraz komisja / $adminPass\n";
}
$adminId = (int)val("SELECT id FROM users WHERE role = 'admin' ORDER BY id");

// ---------- Zdjęcia ----------
function demo_img(string $name): string
{
    $dir = ROOT_DIR . '/uploads/demo';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    copy(__DIR__ . "/demo-img/$name.png", "$dir/$name.png");
    return "uploads/demo/$name.png";
}

// ---------- Pytania ----------
$cats = array_map('intval', array_column(all('SELECT id FROM categories ORDER BY position, id'), 'id'));
// [kategoria 1–6, typ, punkty, trudność, treść, zdjęcie, opis zdjęcia, odpowiedzi [tekst, poprawna, zdjęcie], akceptowane, wyjaśnienie]
$Q = [
    [1, 'single', 1, 2, 'Po czym najłatwiej rozpoznać, że wideorozmowa z „wujkiem” może być deepfake’iem?', null, null, [
        ['Obraz ma bardzo wysoką rozdzielczość', 0], ['Ruch ust nie pasuje do słów, a twarz rozmywa się przy szybkim ruchu głowy', 1],
        ['Rozmowa trwa krócej niż 5 minut', 0], ['Wujek dzwoni z komputera, a nie z telefonu', 0]], null, 'Typowe artefakty deepfake: rozjechana synchronizacja ust, migotanie krawędzi twarzy, nienaturalne mruganie.'],
    [1, 'short', 1, 2, 'Jak nazywa się fałszywe nagranie, w którym sztuczna inteligencja podmienia twarz lub głos prawdziwej osoby? Wpisz jedno słowo.', null, null, [], "deepfake\ndeep fake\ndeepfejk", null],
    [1, 'multi', 2, 2, 'Których informacji **nie** należy wpisywać do czatu z AI? Zaznacz wszystkie.', null, null, [
        ['Numer PESEL', 1], ['Hasło do dziennika elektronicznego', 1], ['Pytanie o wzór na pole koła', 0], ['Adres domowy z numerem mieszkania', 1]], null, null],
    [2, 'single', 1, 1, 'Dostajesz taki SMS. Co robisz?', 'sms', 'SMS od „PaczkoPost” z prośbą o dopłatę 1,99 zł przez link paczkopost-dostawa.top', [
        ['Klikam link i płacę, to tylko 1,99 zł', 0], ['Odpisuję SMS-em z pytaniem, o jaką paczkę chodzi', 0],
        ['Nie klikam linku i sprawdzam przesyłkę w oficjalnej aplikacji przewoźnika', 1], ['Przesyłam SMS znajomym, żeby sprawdzili link', 0]], null, 'Presja czasu i mała kwota to klasyczny phishing „na dopłatę”.'],
    [2, 'single', 1, 1, 'Co w tej wiadomości jest najbardziej podejrzane?', 'mama', 'Czat z nieznanego numeru: „tu mama, nowy numer, wygeneruj kod BLIK”', [
        ['Nowy numer i pilna prośba o kod BLIK', 1], ['Emotikona w pierwszej wiadomości', 0], ['Wiadomość przyszła wieczorem', 0], ['Długość wiadomości', 0]], null, null],
    [2, 'tf', 1, 1, 'Bank może poprosić cię SMS-em o podanie pełnego hasła do konta.', null, null, [['Prawda', 0], ['Fałsz', 1]], null, null],
    [3, 'single', 1, 3, 'Do jakiej domeny naprawdę prowadzi adres widoczny na zrzucie ekranu?', 'url', 'Pasek adresu: https://www.bank-kowalski.pl.logowanie-24.com/klient/start', [
        ['bank-kowalski.pl', 0], ['logowanie-24.com', 1], ['www.bank-kowalski', 0], ['pl.logowanie-24', 0]], null, 'Liczy się domena tuż przed pierwszym ukośnikiem: logowanie-24.com. Reszta to subdomeny.'],
    [3, 'multi', 2, 2, 'Które hasła są silne? Zaznacz wszystkie poprawne.', null, null, [
        ['Kasia2012', 0], ['Rower!Zielony!Most!41', 1], ['qwerty123', 0], ['trzy-losowe-slowa-i-7', 1]], null, null],
    [3, 'single', 1, 2, 'Co daje weryfikacja dwuetapowa (2FA)?', null, null, [
        ['Hasło zmienia się samo co dwa tygodnie', 0], ['Do zalogowania potrzebne jest hasło i drugi składnik, np. kod z aplikacji', 1],
        ['Konto jest widoczne tylko dla dwóch osób', 0], ['Logowanie trwa dwa razy krócej', 0]], null, null],
    [4, 'single', 1, 1, 'Co w tym wpisie jest najbardziej ryzykowne?', 'post', 'Wpis z lokalizacją ul. Słoneczna 5 i informacją, że dom jest pusty do niedzieli', [
        ['Zdjęcie zachodu słońca', 0], ['Informacja, że dom stoi pusty, razem z adresem i miejscem klucza', 1], ['Liczba polubień', 0], ['Hasztagi #wakacje #morze', 0]], null, null],
    [4, 'tf', 1, 2, 'Zdjęcie zrobione telefonem może zawierać współrzędne GPS miejsca, w którym je zrobiono.', null, null, [['Prawda', 1], ['Fałsz', 0]], null, 'Metadane EXIF mogą zawierać lokalizację.'],
    [5, 'single', 1, 1, 'Kolega z klasy jest wyśmiewany na grupie klasowej. Co najlepiej zrobić?', 'chat', 'Czat klasy 7B: wyśmiewanie Kuby i pomysł wrzucenia nagrania do sieci', [
        ['Dołączyć do żartów, żeby nie odstawać', 0], ['Zrobić zrzuty ekranu, wesprzeć kolegę i powiedzieć zaufanemu dorosłemu', 1],
        ['Wyjść z grupy i o wszystkim zapomnieć', 0], ['Odpisać obraźliwie autorom wiadomości', 0]], null, null],
    [5, 'single', 1, 2, 'Pod jakim numerem działa bezpłatny Telefon Zaufania dla Dzieci i Młodzieży?', null, null, [
        ['112', 0], ['116 111', 1], ['997', 0], ['800 100 100', 0]], null, '800 100 100 to telefon dla rodziców i nauczycieli w sprawie bezpieczeństwa dzieci.'],
    [6, 'single', 1, 1, 'Które urządzenie łączy domową sieć z internetem i rozgłasza Wi-Fi?', null, null, [
        ['', 1, 'router', 'Router z trzema antenami'], ['', 0, 'pendrive', 'Pendrive 32 GB'], ['', 0, 'kamera', 'Kamera internetowa'], ['', 0, 'drukarka', 'Drukarka']], null, null],
    [6, 'single', 1, 2, 'Co oznacza kłódka obok adresu strony w przeglądarce?', null, null, [
        ['Strona jest uczciwa i bezpieczna', 0], ['Połączenie z serwerem jest szyfrowane', 1], ['Strona należy do banku', 0], ['Na stronie nie ma wirusów', 0]], null, 'Kłódkę ma też wiele stron oszustów.'],
    [6, 'multi', 2, 2, 'Które działania chronią komputer przed złośliwym oprogramowaniem?', null, null, [
        ['Instalowanie aktualizacji systemu', 1], ['Pobieranie programów tylko z oficjalnych źródeł', 1], ['Wyłączenie zapory sieciowej', 0], ['Otwieranie załączników od nieznajomych', 0]], null, null],
    [6, 'short', 1, 3, 'Podaj trzyliterowy skrót usługi, która tworzy zaszyfrowany tunel między twoim urządzeniem a innym serwerem.', null, null, [], 'VPN', null],
];
$qids = [];
foreach ($Q as [$cat, $type, $points, $diff, $body, $img, $alt, $opts, $accepted, $expl]) {
    $qid = insert('questions', [
        'category_id' => $cats[$cat - 1] ?? null, 'type' => $type, 'body' => $body,
        'image' => $img ? demo_img($img) : null, 'image_alt' => $alt, 'points' => $points, 'difficulty' => $diff,
        'partial' => $type === 'multi' ? 1 : 0, 'accepted' => $accepted, 'explanation' => $expl, 'status' => 'ready',
        'created_by' => $adminId, 'created_at' => $now, 'updated_at' => $now,
    ]);
    foreach ($opts as $i => $o) {
        insert('options', [
            'question_id' => $qid, 'body' => $o[0], 'correct' => $o[1], 'position' => $i + 1,
            'image' => isset($o[2]) ? demo_img($o[2]) : null, 'image_alt' => $o[3] ?? null,
        ]);
    }
    $qids[] = $qid;
}
echo 'Pytania: ' . count($qids) . "\n";

// ---------- Etapy ----------
$d = fn (string $s) => (new DateTime($s))->getTimestamp();
$opens1 = $today ? (int)(floor(($now - 3 * 3600) / 3600) * 3600) : $d('2027-03-03 10:00');
$practice = insert('stages', [
    'name' => 'Test próbny', 'kind' => 'practice', 'description' => 'Sprawdźcie, jak działa platforma. Wynik nie liczy się do konkursu.',
    'opens_at' => $now - 3600, 'closes_at' => $d('2027-03-02 23:59'), 'duration_min' => 15, 'access_code' => null, 'access' => 'all',
    'shuffle_questions' => 1, 'shuffle_options' => 1, 'show_score' => 1, 'qualify_count' => 0, 'position' => 1, 'created_at' => $now,
]);
$final = insert('stages', [
    'name' => 'Finał – część I (test)', 'kind' => 'test', 'description' => 'Część teoretyczna finału w pracowni TZN. Po przerwie zadania praktyczne.',
    'opens_at' => $d('2027-03-10 09:55'), 'closes_at' => $d('2027-03-10 10:45'), 'duration_min' => 30, 'access_code' => 'FINAL7', 'access' => 'list',
    'shuffle_questions' => 1, 'shuffle_options' => 1, 'show_score' => 0, 'qualify_count' => 0, 'position' => 3, 'created_at' => $now,
]);
$stage1 = insert('stages', [
    'name' => 'I etap – test online', 'kind' => 'test', 'description' => 'Test w pracowni komputerowej waszej szkoły, pod opieką nauczyciela.',
    'opens_at' => $opens1, 'closes_at' => $opens1 + 5 * 3600, 'duration_min' => 30, 'access_code' => 'CYBER27', 'access' => 'all',
    'shuffle_questions' => 1, 'shuffle_options' => 1, 'show_score' => 0, 'qualify_count' => 25, 'next_stage_id' => $final, 'position' => 2, 'created_at' => $now,
]);
foreach ([['Zadanie 1: bezpieczne konto (hasło, 2FA, odzyskiwanie)', 10], ['Zadanie 2: analiza podejrzanego e-maila', 10], ['Zadanie 3: plakat „CyberTarcza” w edytorze grafiki', 15]] as $i => [$name, $max]) {
    insert('tasks', ['stage_id' => $final, 'name' => $name, 'max_points' => $max, 'position' => $i + 1]);
}
foreach ($qids as $i => $qid) {
    insert('stage_questions', ['stage_id' => $stage1, 'question_id' => $qid, 'position' => $i + 1]);
    if (in_array($i, [0, 3, 6, 9, 13], true)) {
        insert('stage_questions', ['stage_id' => $practice, 'question_id' => $qid, 'position' => $i + 1]);
    }
    if ($i % 2 === 1 || $i === 16) {
        insert('stage_questions', ['stage_id' => $final, 'question_id' => $qid, 'position' => $i + 1]);
    }
}
echo "Etapy: test próbny, I etap, finał\n";

// ---------- Drużyny (fikcyjne) ----------
$towns = ['Częstochowa', 'Częstochowa', 'Częstochowa', 'Myszków', 'Kłobuck', 'Lubliniec', 'Blachownia', 'Koniecpol', 'Zawiercie', 'Olsztyn', 'Mstów', 'Poczesna', 'Konopiska', 'Rędziny', 'Janów', 'Kamienica Polska'];
$first = ['Antoni', 'Zofia', 'Jan', 'Hanna', 'Franciszek', 'Julia', 'Aleksander', 'Maja', 'Szymon', 'Lena', 'Filip', 'Alicja', 'Wojciech', 'Oliwia', 'Kacper', 'Laura', 'Mikołaj', 'Pola', 'Igor', 'Amelia', 'Tymon', 'Nadia', 'Marcel', 'Iga'];
$letters = 'ABCDEFGHIKLMNOPRSTWZ';
$teamIds = [];
$schoolCount = [];
for ($i = 0; $i < 40; $i++) {
    $town = $towns[$i % count($towns)];
    $nr = ($i % 7) + 1 + intdiv($i, 16) * 7;
    $school = 'Szkoła Podstawowa nr ' . $nr . ' w ' . ['Częstochowa' => 'Częstochowie', 'Myszków' => 'Myszkowie', 'Kłobuck' => 'Kłobucku', 'Lubliniec' => 'Lublińcu', 'Blachownia' => 'Blachowni', 'Koniecpol' => 'Koniecpolu', 'Zawiercie' => 'Zawierciu', 'Olsztyn' => 'Olsztynie', 'Mstów' => 'Mstowie', 'Poczesna' => 'Poczesnej', 'Konopiska' => 'Konopiskach', 'Rędziny' => 'Rędzinach', 'Janów' => 'Janowie', 'Kamienica Polska' => 'Kamienicy Polskiej'][$town];
    $schoolCount[$school] = ($schoolCount[$school] ?? 0) + 1;
    $teamIds[] = insert('teams', [
        'login' => sprintf('chipset%03d', $i + 1), 'password_hash' => password_hash('demo1234', PASSWORD_DEFAULT),
        'name' => 'Grupa ' . $schoolCount[$school] . ' – SP ' . $nr . ' ' . $town, 'school' => $school, 'city' => $town,
        'guardian_name' => ['Anna', 'Tomasz', 'Katarzyna', 'Piotr', 'Agnieszka', 'Marek', 'Ewa', 'Paweł', 'Joanna', 'Krzysztof', 'Beata'][$i % 11] . ' ' . $letters[($i * 3) % strlen($letters)] . '.',
        'guardian_email' => sprintf('opiekun%03d@example.org', $i + 1), 'guardian_phone' => '',
        'member1' => $first[($i * 2) % count($first)] . ' ' . $letters[$i % strlen($letters)] . '.',
        'member2' => $first[($i * 2 + 1) % count($first)] . ' ' . $letters[($i + 7) % strlen($letters)] . '.',
        'consent' => $i % 9 === 4 ? 0 : 1, 'active' => 1, 'created_at' => $now,
    ]);
}
echo "Drużyny: 40 (loginy chipset001–chipset040, hasło demo1234)\n";

// ---------- Symulacja I etapu ----------
if ($simulate) {
    $stage = one('SELECT * FROM stages WHERE id = ?', [$stage1]);
    $qs = questions_with_options($qids);
    $types = array_keys(EVENT_TYPES_DEMO);
    foreach ($teamIds as $k => $tid) {
        if ($k % 10 === 7) {
            continue; // kilka drużyn nie przystąpiło
        }
        $skill = 0.35 + 0.6 * (mt_rand(0, 1000) / 1000);
        $running = $today && $k < 5;
        $maxStart = $today ? max(0, $now - (int)$stage['opens_at'] - 31 * 60) : 4 * 3600;
        $start = $running ? $now - mt_rand(4, 22) * 60 : (int)$stage['opens_at'] + mt_rand(0, $maxStart);
        $layout = build_layout($stage);
        $aid = insert('attempts', [
            'stage_id' => $stage1, 'team_id' => $tid, 'started_at' => $start, 'deadline_at' => attempt_deadline($stage, $start),
            'layout' => json_encode($layout), 'ip' => '10.0.' . ($k % 16) . '.' . (20 + $k), 'user_agent' => 'Demo', 'max_score' => stage_max_points($stage1),
        ]);
        update('teams', ['last_login_at' => $start - mt_rand(30, 300)], 'id = ?', [$tid]);
        $answerN = $running ? mt_rand(3, 12) : count($layout['q']);
        foreach (array_slice($layout['q'], 0, $answerN) as $qid) {
            $q = $qs[$qid];
            $good = mt_rand(0, 1000) / 1000 < $skill;
            if ($q['type'] === 'short') {
                $resp = ['t' => $good ? strtok((string)$q['accepted'], "\n") : 'nie wiem'];
            } else {
                $correct = array_keys(array_filter($q['options'], fn ($o) => (int)$o['correct']));
                $wrong = array_keys(array_filter($q['options'], fn ($o) => !(int)$o['correct']));
                $resp = ['o' => $good ? $correct : [$wrong[array_rand($wrong)]]];
            }
            insert('answers', ['attempt_id' => $aid, 'question_id' => $qid, 'response' => json_encode($resp), 'saved_at' => min($now - 5, $start + mt_rand(30, 1200))]);
        }
        $nEvents = mt_rand(0, 10) > 7 ? mt_rand(1, 7) : 0;
        for ($e = 0; $e < $nEvents; $e++) {
            insert('events', ['attempt_id' => $aid, 'type' => $types[mt_rand(0, count($types) - 1)], 'detail' => 'poza testem ' . mt_rand(2, 40) . ' s', 'created_at' => $start + mt_rand(60, 1500)]);
        }
        update('attempts', ['events_count' => $nEvents], 'id = ?', [$aid]);
        if (!$running) {
            $dur = mt_rand(11 * 60, 30 * 60);
            update('attempts', ['finished_at' => min($start + $dur, attempt_deadline($stage, $start)), 'finish_reason' => $dur >= 30 * 60 ? 'time' : 'team'], 'id = ?', [$aid]);
            score_attempt($aid);
        }
    }
    echo "Symulacja I etapu: gotowe\n";
}

