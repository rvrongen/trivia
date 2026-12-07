<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function trivia_driver(): string
{
    $driver = trivia_config()['driver'];
    return $driver === 'sqlite' ? 'sqlite' : 'mysql';
}

function trivia_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = trivia_config();
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    if (trivia_driver() === 'sqlite') {
        $dir = dirname($cfg['sqlite_path']);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Kan datamap niet aanmaken: ' . $dir);
        }
        $pdo = new PDO('sqlite:' . $cfg['sqlite_path'], null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $cfg['host'],
            $cfg['port'],
            $cfg['database']
        );
        $pdo = new PDO($dsn, $cfg['user'], $cfg['password'], $options);
    }

    trivia_create_schema($pdo);
    trivia_migrate($pdo);
    trivia_seed_if_empty($pdo);

    return $pdo;
}

function trivia_create_schema(PDO $pdo): void
{
    $sqlite = trivia_driver() === 'sqlite';
    $pk     = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $catFk  = $sqlite ? 'INTEGER NOT NULL REFERENCES categories(id) ON DELETE CASCADE' : 'INT UNSIGNED NOT NULL';
    $bool   = $sqlite ? 'INTEGER NOT NULL DEFAULT 1' : 'TINYINT(1) NOT NULL DEFAULT 1';
    $suffix = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $ts     = 'BIGINT NOT NULL';

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id $pk,
            name VARCHAR(60) NOT NULL UNIQUE,
            active $bool,
            created_at $ts
        )$suffix
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS questions (
            id $pk,
            category_id $catFk,
            text VARCHAR(400) NOT NULL,
            option1 VARCHAR(160) NOT NULL,
            option2 VARCHAR(160) NOT NULL,
            option3 VARCHAR(160) NOT NULL,
            option4 VARCHAR(160) NOT NULL,
            correct TINYINT NOT NULL,
            explanation " . ($sqlite ? "TEXT NOT NULL DEFAULT ''" : "VARCHAR(600) NOT NULL DEFAULT ''") . ",
            active $bool,
            created_at $ts
        )$suffix
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS games (
            id VARCHAR(36) PRIMARY KEY,
            created_at $ts,
            payload " . ($sqlite ? 'TEXT NOT NULL' : 'MEDIUMTEXT NOT NULL') . "
        )$suffix
    ");

    if ($sqlite) {
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_questions_category ON questions(category_id)');
    } else {
        // MySQL kent geen CREATE INDEX IF NOT EXISTS: negeer 'bestaat al'-fouten.
        try {
            $pdo->exec('CREATE INDEX idx_questions_category ON questions(category_id)');
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'duplicate key name') === false) {
                throw $e;
            }
        }
        try {
            $pdo->exec('ALTER TABLE questions ADD CONSTRAINT fk_questions_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE');
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'duplicate') === false && stripos($e->getMessage(), 'exists') === false) {
                throw $e;
            }
        }
    }
}

function trivia_column_exists(PDO $pdo, string $table, string $column): bool
{
    if (trivia_driver() === 'sqlite') {
        foreach ($pdo->query("PRAGMA table_info($table)")->fetchAll() as $col) {
            if ($col['name'] === $column) {
                return true;
            }
        }
        return false;
    }
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS n FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetch()['n'] > 0;
}

function trivia_migrate(PDO $pdo): void
{
    // Migratie voor bestaande databases zonder 'explanation'-kolom.
    if (!trivia_column_exists($pdo, 'questions', 'explanation')) {
        $col = trivia_driver() === 'sqlite'
            ? "explanation TEXT NOT NULL DEFAULT ''"
            : "explanation VARCHAR(600) NOT NULL DEFAULT ''";
        $pdo->exec("ALTER TABLE questions ADD COLUMN $col");
    }
}

function trivia_seed_if_empty(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) AS n FROM categories')->fetch()['n'];
    if ($count > 0) {
        return;
    }

    $ts = time();
    $insCat = $pdo->prepare('INSERT INTO categories (name, active, created_at) VALUES (?, 1, ?)');
    $insQ = $pdo->prepare(
        'INSERT INTO questions (category_id, text, option1, option2, option3, option4, correct, explanation, active, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)'
    );

    $seed = [
        ['Aardrijkskunde', [
            ['Wat is de hoofdstad van Australië?', ['Sydney', 'Canberra', 'Melbourne', 'Perth'], 1,
             'Canberra werd in 1913 speciaal als hoofdstad gebouwd, als compromis tussen de rivaliserende steden Sydney en Melbourne.'],
            ['Welke rivier stroomt door Egypte?', ['De Nijl', 'De Amazone', 'De Donau', 'De Ganges'], 0,
             'De Nijl is met ruim 6600 kilometer de langste rivier van Afrika en stroomt onder meer door Soedan en Egypte.'],
            ['Wat is het hoogste gebergte ter wereld?', ['De Alpen', 'De Andes', 'De Himalaya', 'De Rocky Mountains'], 2,
             'Met een top van 8848 meter is de Mount Everest in de Himalaya de hoogste berg van het gebergte én van de wereld.'],
            ['Hoeveel provincies heeft Nederland?', ['10', '11', '12', '13'], 2,
             'Nederland telt 12 provincies; Zuid-Holland is de dichtstbevolkte en Flevoland de jongste.'],
        ]],
        ['Geschiedenis', [
            ['In welk jaar viel de Berlijnse Muur?', ['1987', '1989', '1991', '1993'], 1,
             'Op 9 november 1989 openden de grenzen; dat wordt gezien als de val van de Muur, twee jaar vóór de Duitse hereniging.'],
            ['Wie was de eerste koning der Nederlanden?', ['Willem I', 'Willem II', 'Willem III', 'Willem-Alexander'], 0,
             'Willem Frederik, prins van Oranje-Nassau, werd in 1815 de eerste koning van het Verenigd Koninkrijk der Nederlanden.'],
            ['Wanneer eindigde de Tweede Wereldoorlog in Europa?', ['4 mei 1945', '5 mei 1945', '8 mei 1945', '9 mei 1945'], 2,
             'Nazi-Duitsland capituleerde op 8 mei 1945; in Nederland vieren we de bevrijding op 5 mei, na de capitulatie van 4 mei in Wageningen.'],
            ['Welk volk bouwde Machu Picchu?', ['De Azteken', "De Maya's", "De Inca's", 'De Tolteken'], 2,
             'Machu Picchu werd in de 15e eeuw gebouwd door de Inca’s, op een bergrug in het Andesgebergte van Peru.'],
        ]],
        ['Wetenschap', [
            ['Wat is het chemische symbool voor goud?', ['Go', 'Gd', 'Au', 'Ag'], 2,
             'Au komt van het Latijnse woord voor goud, aurum; Ag (argentum) is het symbool voor zilver.'],
            ['Hoeveel botten heeft een volwassen mens ongeveer?', ['106', '156', '206', '256'], 2,
             'Een volwassene heeft ongeveer 206 botten; baby’s beginnen met ruim 300, die deels met elkaar vergroeien.'],
            ['Welke planeet staat het dichtst bij de zon?', ['Venus', 'Mars', 'Mercurius', 'Aarde'], 2,
             'Mercurius staat het dichtst bij de zon, gevolgd door Venus en dan de Aarde.'],
            ['Wat is de snelheid van licht (ongeveer)?', ['300.000 km/s', '30.000 km/s', '3.000 km/s', '3.000.000 km/s'], 0,
             'Licht plant zich in vacuüm voort met 299.792 kilometer per seconde, meestal afgerond naar 300.000.'],
        ]],
        ['Sport', [
            ['Hoeveel spelers heeft een voetbalteam op het veld?', ['9', '10', '11', '12'], 2,
             'Elk team begint met 11 spelers, waaronder de keeper; bij een rode kaart kan een team met minder spelen.'],
            ['In welk land werden de Olympische Spelen van 2024 gehouden?', ['Japan', 'Frankrijk', 'Brazilië', 'China'], 1,
             'Parijs organiseerde de Zomerspelen van 2024; in 2020 (gehouden in 2021) was Tokio de gaststad.'],
            ['Hoe lang is een marathon?', ['32,195 km', '42,195 km', '52,195 km', '62,195 km'], 1,
             'De marathon is 42,195 kilometer, genoemd naar de legendarische loop van het Griekse Marathon naar Athene.'],
            ['Welk land werd wereldkampioen voetbal in 2022?', ['Frankrijk', 'Brazilië', 'Argentinië', 'Nederland'], 2,
             'Argentinië won het WK in Qatar door Frankrijk na strafschoppen te verslaan; Lionel Messi eindigde als best speler.'],
        ]],
    ];

    foreach ($seed as [$catName, $questions]) {
        $insCat->execute([$catName, $ts]);
        $catId = (int) $pdo->lastInsertId();
        foreach ($questions as [$text, $options, $correct, $explanation]) {
            $insQ->execute([$catId, $text, $options[0], $options[1], $options[2], $options[3], $correct, $explanation, $ts]);
        }
    }
}

/* ---------- categorieën ---------- */

function list_active_categories(): array
{
    $order = trivia_driver() === 'mysql' ? 'c.name' : 'c.name COLLATE NOCASE';
    $rows = trivia_db()->query("
        SELECT c.id, c.name,
               COALESCE(SUM(CASE WHEN q.active = 1 THEN 1 ELSE 0 END), 0) AS question_count
        FROM categories c
        LEFT JOIN questions q ON q.category_id = c.id
        WHERE c.active = 1
        GROUP BY c.id, c.name
        ORDER BY $order
    ")->fetchAll();

    return array_map(static fn (array $r): array => [
        'id'             => (int) $r['id'],
        'name'           => $r['name'],
        'question_count' => (int) $r['question_count'],
    ], $rows);
}

function list_all_categories(): array
{
    $order = trivia_driver() === 'mysql' ? 'c.name' : 'c.name COLLATE NOCASE';
    $rows = trivia_db()->query("
        SELECT c.id, c.name, c.active,
               COALESCE(SUM(CASE WHEN q.active = 1 THEN 1 ELSE 0 END), 0) AS question_count,
               COUNT(q.id) AS total_questions
        FROM categories c
        LEFT JOIN questions q ON q.category_id = c.id
        GROUP BY c.id, c.name, c.active
        ORDER BY $order
    ")->fetchAll();

    return array_map(static fn (array $r): array => [
        'id'             => (int) $r['id'],
        'name'           => $r['name'],
        'active'         => (bool) (int) $r['active'],
        'question_count' => (int) $r['question_count'],
        'total_questions' => (int) $r['total_questions'],
    ], $rows);
}

function get_category(int $id): ?array
{
    $stmt = trivia_db()->prepare('SELECT id, name, active FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function get_category_by_name(string $name): ?array
{
    $stmt = trivia_db()->prepare('SELECT id, name, active FROM categories WHERE name = ?');
    $stmt->execute([$name]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function create_category(string $name, bool $active = true): array
{
    $pdo = trivia_db();
    $stmt = $pdo->prepare('INSERT INTO categories (name, active, created_at) VALUES (?, ?, ?)');
    $stmt->execute([$name, $active ? 1 : 0, time()]);
    $cat = get_category((int) $pdo->lastInsertId());
    if ($cat === null) {
        throw new ApiException('Kennisgebied kon niet worden aangemaakt', 500);
    }
    return ['id' => (int) $cat['id'], 'name' => $cat['name'], 'active' => (bool) (int) $cat['active']];
}

function update_category(int $id, ?string $name, ?bool $active): ?array
{
    $cat = get_category($id);
    if ($cat === null) {
        return null;
    }
    $newName = $name ?? $cat['name'];
    $newActive = $active === null ? (int) $cat['active'] : ($active ? 1 : 0);
    $stmt = trivia_db()->prepare('UPDATE categories SET name = ?, active = ? WHERE id = ?');
    $stmt->execute([$newName, $newActive, $id]);
    return ['id' => $id, 'name' => $newName, 'active' => (bool) $newActive];
}

function delete_category(int $id): bool
{
    $stmt = trivia_db()->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

/* ---------- vragen ---------- */

function list_questions(int $categoryId): array
{
    $stmt = trivia_db()->prepare(
        'SELECT id, category_id, text, option1, option2, option3, option4, correct, explanation, active
         FROM questions WHERE category_id = ? ORDER BY id DESC'
    );
    $stmt->execute([$categoryId]);

    return array_map('trivia_map_question', $stmt->fetchAll());
}

function get_question(int $id): ?array
{
    $stmt = trivia_db()->prepare(
        'SELECT id, category_id, text, option1, option2, option3, option4, correct, explanation, active
         FROM questions WHERE id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : trivia_map_question($row);
}

function create_question(int $categoryId, string $text, array $options, int $correct, bool $active = true, string $explanation = ''): array
{
    $pdo = trivia_db();
    $stmt = $pdo->prepare(
        'INSERT INTO questions (category_id, text, option1, option2, option3, option4, correct, explanation, active, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$categoryId, $text, $options[0], $options[1], $options[2], $options[3], $correct, $explanation, $active ? 1 : 0, time()]);
    $q = get_question((int) $pdo->lastInsertId());
    if ($q === null) {
        throw new ApiException('Vraag kon niet worden aangemaakt', 500);
    }
    return $q;
}

function update_question(int $id, ?string $text, ?array $options, ?int $correct, ?bool $active, ?string $explanation = null): ?array
{
    $q = get_question($id);
    if ($q === null) {
        return null;
    }
    $newText = $text ?? $q['text'];
    $newOptions = $options ?? $q['options'];
    $newCorrect = $correct ?? $q['correct'];
    $newActive = $active === null ? ($q['active'] ? 1 : 0) : ($active ? 1 : 0);
    $newExplanation = $explanation ?? $q['explanation'];

    $stmt = trivia_db()->prepare(
        'UPDATE questions SET text = ?, option1 = ?, option2 = ?, option3 = ?, option4 = ?, correct = ?, explanation = ?, active = ?
         WHERE id = ?'
    );
    $stmt->execute([$newText, $newOptions[0], $newOptions[1], $newOptions[2], $newOptions[3], $newCorrect, $newExplanation, $newActive, $id]);

    return get_question($id);
}

function delete_question(int $id): bool
{
    $stmt = trivia_db()->prepare('DELETE FROM questions WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

function trivia_map_question(array $r): array
{
    return [
        'id'          => (int) $r['id'],
        'category_id' => (int) $r['category_id'],
        'text'        => $r['text'],
        'options'     => [$r['option1'], $r['option2'], $r['option3'], $r['option4']],
        'correct'     => (int) $r['correct'],
        'explanation' => (string) ($r['explanation'] ?? ''),
        'active'      => (bool) (int) $r['active'],
    ];
}

/* ---------- random vragen voor het spel ---------- */

function pick_random_questions(int $categoryId, int $limit): array
{
    $limit = max(1, min(100, $limit));
    $rand = trivia_driver() === 'mysql' ? 'RAND()' : 'RANDOM()';
    $stmt = trivia_db()->prepare(
        "SELECT id, text, option1, option2, option3, option4, correct
         FROM questions
         WHERE category_id = ? AND active = 1
         ORDER BY $rand
         LIMIT $limit"
    );
    $stmt->execute([$categoryId]);
    return $stmt->fetchAll();
}

/* ---------- spellen (juiste antwoorden blijven serverzijde) ---------- */

function save_game(string $id, array $payload): void
{
    $sql = trivia_driver() === 'sqlite'
        ? 'INSERT INTO games (id, created_at, payload) VALUES (?, ?, ?)
           ON CONFLICT(id) DO UPDATE SET payload = excluded.payload, created_at = excluded.created_at'
        : 'REPLACE INTO games (id, created_at, payload) VALUES (?, ?, ?)';
    $stmt = trivia_db()->prepare($sql);
    $stmt->execute([$id, time(), json_encode($payload, JSON_UNESCAPED_UNICODE)]);
}

function get_game(string $id): ?array
{
    $stmt = trivia_db()->prepare('SELECT id, created_at, payload FROM games WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row === false) {
        return null;
    }
    $payload = json_decode($row['payload'], true);
    if (!is_array($payload)) {
        return null;
    }
    return ['id' => $row['id'], 'created_at' => (int) $row['created_at'], 'payload' => $payload];
}

function delete_expired_games(int $maxAgeSeconds): void
{
    $stmt = trivia_db()->prepare('DELETE FROM games WHERE created_at < ?');
    $stmt->execute([time() - $maxAgeSeconds]);
}
