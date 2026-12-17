<?php
// Skopiuj ten plik jako config.php i dopasuj ustawienia do serwera.
// Bez pliku config.php platforma działa na bazie SQLite w katalogu data/.
return [
    // SQLite (domyślnie, nie wymaga serwera bazy danych):
    'db_dsn'  => 'sqlite:' . __DIR__ . '/data/chipset.sqlite',
    'db_user' => null,
    'db_pass' => null,

    // MySQL / MariaDB (dane z panelu hostingu):
    // 'db_dsn'  => 'mysql:host=localhost;dbname=chipset;charset=utf8mb4',
    // 'db_user' => 'chipset',
    // 'db_pass' => 'tu-wpisz-haslo',

    'timezone'      => 'Europe/Warsaw',
    'upload_max_mb' => 8,      // największe zdjęcie do pytania
    'grace_seconds' => 20,     // tolerancja na opóźnienia sieci przy zapisie po upływie czasu
    'debug'         => false,  // true pokazuje szczegóły błędów; na serwerze produkcyjnym zostaw false
];
