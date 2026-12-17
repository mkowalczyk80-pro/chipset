<?php
// Struktura bazy danych. Jedna definicja dla SQLite i MySQL/MariaDB.
// Czasy zapisujemy jako znacznik Unix (sekundy), więc strefa czasowa bazy nie ma znaczenia.
declare(strict_types=1);

const SCHEMA_VERSION = 1;

function schema_sql(string $driver): array
{
    $my = $driver === 'mysql';
    $map = [
        '{PK}'  => $my ? 'INT NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT',
        '{ID}'  => $my ? 'INT' : 'INTEGER',
        '{STR}' => $my ? 'VARCHAR(190)' : 'TEXT',
        '{TXT}' => $my ? 'MEDIUMTEXT' : 'TEXT',
        '{NUM}' => $my ? 'DOUBLE' : 'REAL',
        '{TS}'  => $my ? 'BIGINT' : 'INTEGER',
        '{INT}' => $my ? 'INT' : 'INTEGER',
        '{END}' => $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '',
    ];
    $tables = [
        "CREATE TABLE settings (
            k {STR} NOT NULL PRIMARY KEY,
            v {TXT}
        ){END}",
        "CREATE TABLE users (
            id {PK},
            login {STR} NOT NULL UNIQUE,
            name {STR} NOT NULL,
            email {STR},
            role {STR} NOT NULL DEFAULT 'komisja',
            password_hash {STR} NOT NULL,
            active {INT} NOT NULL DEFAULT 1,
            created_at {TS} NOT NULL,
            last_login_at {TS}
        ){END}",
        "CREATE TABLE teams (
            id {PK},
            login {STR} NOT NULL UNIQUE,
            password_hash {STR},
            name {STR} NOT NULL,
            school {STR} NOT NULL,
            city {STR},
            guardian_name {STR},
            guardian_email {STR},
            guardian_phone {STR},
            member1 {STR},
            member2 {STR},
            consent {INT} NOT NULL DEFAULT 0,
            notes {TXT},
            active {INT} NOT NULL DEFAULT 1,
            session_token {STR},
            created_at {TS} NOT NULL,
            last_login_at {TS}
        ){END}",
        "CREATE TABLE categories (
            id {PK},
            name {STR} NOT NULL,
            position {INT} NOT NULL DEFAULT 0
        ){END}",
        "CREATE TABLE questions (
            id {PK},
            category_id {ID},
            type {STR} NOT NULL DEFAULT 'single',
            body {TXT} NOT NULL,
            image {STR},
            image_alt {STR},
            points {NUM} NOT NULL DEFAULT 1,
            difficulty {INT} NOT NULL DEFAULT 2,
            partial {INT} NOT NULL DEFAULT 0,
            accepted {TXT},
            explanation {TXT},
            status {STR} NOT NULL DEFAULT 'draft',
            created_by {ID},
            created_at {TS} NOT NULL,
            updated_at {TS} NOT NULL,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        ){END}",
        "CREATE TABLE options (
            id {PK},
            question_id {ID} NOT NULL,
            body {TXT},
            image {STR},
            image_alt {STR},
            correct {INT} NOT NULL DEFAULT 0,
            position {INT} NOT NULL DEFAULT 0,
            FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
        ){END}",
        "CREATE TABLE stages (
            id {PK},
            name {STR} NOT NULL,
            kind {STR} NOT NULL DEFAULT 'test',
            description {TXT},
            opens_at {TS},
            closes_at {TS},
            duration_min {INT} NOT NULL DEFAULT 30,
            access_code {STR},
            access {STR} NOT NULL DEFAULT 'all',
            shuffle_questions {INT} NOT NULL DEFAULT 1,
            shuffle_options {INT} NOT NULL DEFAULT 1,
            show_score {INT} NOT NULL DEFAULT 0,
            results_published {INT} NOT NULL DEFAULT 0,
            qualify_count {INT} NOT NULL DEFAULT 25,
            next_stage_id {ID},
            position {INT} NOT NULL DEFAULT 0,
            created_at {TS} NOT NULL
        ){END}",
        "CREATE TABLE stage_questions (
            stage_id {ID} NOT NULL,
            question_id {ID} NOT NULL,
            position {INT} NOT NULL DEFAULT 0,
            PRIMARY KEY (stage_id, question_id),
            FOREIGN KEY (stage_id) REFERENCES stages(id) ON DELETE CASCADE,
            FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
        ){END}",
        "CREATE TABLE stage_teams (
            stage_id {ID} NOT NULL,
            team_id {ID} NOT NULL,
            PRIMARY KEY (stage_id, team_id),
            FOREIGN KEY (stage_id) REFERENCES stages(id) ON DELETE CASCADE,
            FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
        ){END}",
        "CREATE TABLE attempts (
            id {PK},
            stage_id {ID} NOT NULL,
            team_id {ID} NOT NULL,
            started_at {TS} NOT NULL,
            deadline_at {TS} NOT NULL,
            finished_at {TS},
            finish_reason {STR},
            score {NUM},
            max_score {NUM},
            layout {TXT},
            ip {STR},
            user_agent {STR},
            events_count {INT} NOT NULL DEFAULT 0,
            FOREIGN KEY (stage_id) REFERENCES stages(id) ON DELETE CASCADE,
            FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
        ){END}",
        "CREATE TABLE answers (
            id {PK},
            attempt_id {ID} NOT NULL,
            question_id {ID} NOT NULL,
            response {TXT},
            points {NUM},
            override_points {NUM},
            saved_at {TS} NOT NULL,
            UNIQUE (attempt_id, question_id),
            FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE
        ){END}",
        "CREATE TABLE events (
            id {PK},
            attempt_id {ID} NOT NULL,
            type {STR} NOT NULL,
            detail {STR},
            created_at {TS} NOT NULL,
            FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE
        ){END}",
        "CREATE TABLE tasks (
            id {PK},
            stage_id {ID} NOT NULL,
            name {STR} NOT NULL,
            max_points {NUM} NOT NULL DEFAULT 10,
            position {INT} NOT NULL DEFAULT 0,
            FOREIGN KEY (stage_id) REFERENCES stages(id) ON DELETE CASCADE
        ){END}",
        "CREATE TABLE task_scores (
            task_id {ID} NOT NULL,
            team_id {ID} NOT NULL,
            points {NUM},
            note {STR},
            updated_at {TS},
            updated_by {ID},
            PRIMARY KEY (task_id, team_id),
            FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
            FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
        ){END}",
        "CREATE TABLE login_failures (
            id {PK},
            ip {STR},
            login {STR},
            created_at {TS} NOT NULL
        ){END}",
        'CREATE INDEX idx_attempts_stage ON attempts (stage_id, team_id)',
        'CREATE INDEX idx_events_attempt ON events (attempt_id)',
        'CREATE INDEX idx_options_question ON options (question_id)',
        'CREATE INDEX idx_failures ON login_failures (ip, created_at)',
    ];
    return array_map(fn ($s) => strtr($s, $map), $tables);
}

function schema_ensure(PDO $pdo): void
{
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    try {
        $v = $pdo->query("SELECT v FROM settings WHERE k = 'schema_version'")->fetchColumn();
        if ((int)$v >= SCHEMA_VERSION) {
            return;
        }
    } catch (PDOException $e) {
        // Brak tabel: pierwsza instalacja.
        $v = false;
    }
    if ($v === false) {
        foreach (schema_sql($driver) as $sql) {
            $pdo->exec($sql);
        }
        $ins = $pdo->prepare('INSERT INTO categories (name, position) VALUES (?, ?)');
        $areas = [
            'Sztuczna inteligencja i deepfake',
            'Socjotechnika i oszustwa',
            'Tożsamość cyfrowa i hasła',
            'Prywatność i ślad cyfrowy',
            'Cyberprzemoc i higiena cyfrowa',
            'System, sieć i bezpieczeństwo urządzeń',
        ];
        foreach ($areas as $i => $name) {
            $ins->execute([$name, $i + 1]);
        }
        $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?)')->execute(['schema_version', (string)SCHEMA_VERSION]);
    }
    // Miejsce na przyszłe migracje: if ((int)$v < 2) { ... }
}
