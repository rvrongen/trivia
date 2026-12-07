<?php
declare(strict_types=1);

require __DIR__ . '/lib/helpers.php';
require __DIR__ . '/lib/db.php';

// Warnings/notices mogen de JSON-responses nooit vervuilen; ze gaan naar de errorlog.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');

$action = isset($_GET['action']) ? (string) $_GET['action'] : '';

if ($action !== '' && str_starts_with($action, 'admin')) {
    session_name('trivia_admin');
    session_set_cookie_params([
        'lifetime' => 12 * 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

try {
    switch ($action) {
        /* ---------- spel (publiek) ---------- */

        case 'categories':
            require_method('GET');
            out(['categories' => list_active_categories()]);
            break;

        case 'start_game':
            require_method('POST');
            out(action_start_game());
            break;

        case 'answer':
            require_method('POST');
            out(action_answer());
            break;

        /* ---------- admin ---------- */

        case 'admin_session':
            out(['admin' => is_admin()]);
            break;

        case 'admin_login':
            require_method('POST');
            action_admin_login();
            break;

        case 'admin_logout':
            require_method('POST');
            $_SESSION['trivia_admin'] = false;
            session_destroy();
            out(['ok' => true]);
            break;

        case 'admin_categories':
            require_admin();
            out(['categories' => list_all_categories()]);
            break;

        case 'admin_category_create':
            require_method('POST');
            require_admin();
            out(['category' => action_category_create()]);
            break;

        case 'admin_category_update':
            require_method('POST');
            require_admin();
            out(['category' => action_category_update()]);
            break;

        case 'admin_category_delete':
            require_method('POST');
            require_admin();
            out(['deleted' => action_category_delete()]);
            break;

        case 'admin_questions':
            require_admin();
            $categoryId = body_int($_GET, 'category_id', 1, PHP_INT_MAX);
            if (!get_category($categoryId)) {
                throw new ApiException('Kennisgebied bestaat niet', 404);
            }
            out(['questions' => list_questions($categoryId)]);
            break;

        case 'admin_question_create':
            require_method('POST');
            require_admin();
            out(['question' => action_question_create()]);
            break;

        case 'admin_question_update':
            require_method('POST');
            require_admin();
            out(['question' => action_question_update()]);
            break;

        case 'admin_question_delete':
            require_method('POST');
            require_admin();
            $body = read_json_body();
            $id = body_int($body, 'id', 1, PHP_INT_MAX);
            out(['deleted' => delete_question($id)]);
            break;

        case '':
            fail('Geen actie opgegeven', 400);
            break;

        default:
            fail('Onbekende actie', 404);
    }
} catch (ApiException $e) {
    fail($e->getMessage(), $e->getStatus());
} catch (PDOException $e) {
    error_log('[trivia] Databasefout: ' . $e->getMessage());
    fail('Databasefout — controleer de database-instellingen', 500);
} catch (Throwable $e) {
    error_log('[trivia] Serverfout: ' . $e->getMessage());
    fail('Onverwachte serverfout', 500);
}

/* ---------- spelacties ---------- */

function action_start_game(): array
{
    $body = read_json_body();

    $playersRaw = $body['players'] ?? null;
    if (!is_array($playersRaw)) {
        throw new ApiException('Spelers ontbreken');
    }
    $players = [];
    $seen = [];
    foreach ($playersRaw as $raw) {
        if (!is_string($raw)) {
            throw new ApiException('Ongeldige spelersnaam');
        }
        $name = trim($raw);
        if ($name === '' || mb_strlen($name) > 20) {
            throw new ApiException('Spelersnamen moeten 1 tot 20 tekens zijn');
        }
        $lower = mb_strtolower($name, 'UTF-8');
        if (isset($seen[$lower])) {
            throw new ApiException('Spelersnamen moeten uniek zijn');
        }
        $seen[$lower] = true;
        $players[] = $name;
    }
    if (count($players) < 2 || count($players) > 8) {
        throw new ApiException('Het spel heeft minimaal 2 en maximaal 8 spelers');
    }

    $targetPoints = body_int($body, 'targetPoints', 1, 100);
    $perCategory = body_int($body, 'questionsPerCategory', 1, 100);

    $categoryIds = $body['categoryIds'] ?? null;
    if (!is_array($categoryIds) || count($categoryIds) < 1 || count($categoryIds) > 10) {
        throw new ApiException('Kies ten minste één kennisgebied (maximaal 10)');
    }
    $categoryIds = array_values(array_unique(array_map('intval', $categoryIds)));

    $outCategories = [];
    $answers = [];
    foreach ($categoryIds as $categoryId) {
        $cat = get_category($categoryId);
        if ($cat === null || !(int) $cat['active']) {
            continue;
        }
        $questions = pick_random_questions($categoryId, $perCategory);
        if (count($questions) === 0) {
            continue;
        }
        $outCategories[] = [
            'id'        => (int) $cat['id'],
            'name'      => $cat['name'],
            'questions' => array_map(static fn (array $q): array => [
                'id'      => (int) $q['id'],
                'text'    => $q['text'],
                'options' => [$q['option1'], $q['option2'], $q['option3'], $q['option4']],
            ], $questions),
        ];
        foreach ($questions as $q) {
            $answers[(string) $q['id']] = (int) $q['correct'];
        }
    }

    if (count($outCategories) === 0) {
        throw new ApiException('De gekozen kennisgebieden bevatten geen actieve vragen');
    }

    $gameId = bin2hex(random_bytes(16));
    save_game($gameId, ['answers' => $answers]);
    delete_expired_games(24 * 3600);

    return [
        'gameId'               => $gameId,
        'players'              => $players,
        'targetPoints'         => $targetPoints,
        'questionsPerCategory' => $perCategory,
        'categories'           => $outCategories,
    ];
}

function action_answer(): array
{
    $body = read_json_body();
    $gameId = body_str($body, 'gameId', 64);
    $questionId = body_int($body, 'questionId', 1, PHP_INT_MAX);
    $answer = body_int($body, 'answer', 0, 3);

    if (!ctype_xdigit((string) $gameId) || strlen((string) $gameId) !== 32) {
        throw new ApiException('Ongeldige spelreferentie', 404);
    }
    $game = get_game($gameId);
    if ($game === null) {
        throw new ApiException('Spel niet (meer) gevonden — start een nieuw spel', 404);
    }
    $answers = $game['payload']['answers'] ?? [];
    $correctIndex = $answers[(string) $questionId] ?? null;
    if ($correctIndex === null) {
        throw new ApiException('Vraag hoort niet bij dit spel', 404);
    }

    return [
        'correct'       => $answer === $correctIndex,
        'correctIndex'  => $correctIndex,
        'explanation'   => (string) (get_question($questionId)['explanation'] ?? ''),
    ];
}

/* ---------- admin-acties ---------- */

function action_admin_login(): void
{
    $body = read_json_body();
    $password = body_str($body, 'password', 200) ?? '';
    $expected = trivia_config()['admin_password'];
    if ($expected === '' || !hash_equals($expected, $password)) {
        throw new ApiException('Onjuist wachtwoord', 401);
    }
    $_SESSION['trivia_admin'] = true;
    session_regenerate_id(true);
    out(['ok' => true]);
}

function action_category_create(): array
{
    $body = read_json_body();
    $name = body_str($body, 'name', 60);
    if (get_category_by_name($name) !== null) {
        throw new ApiException('Dit kennisgebied bestaat al', 409);
    }
    return create_category($name);
}

function action_category_update(): array
{
    $body = read_json_body();
    $id = body_int($body, 'id', 1, PHP_INT_MAX);
    $name = body_str($body, 'name', 60, false);
    $active = null;
    if (array_key_exists('active', $body) && $body['active'] !== null) {
        $active = (bool) body_int($body, 'active', 0, 1);
    }
    if ($name !== null && get_category_by_name($name) !== null) {
        $existing = get_category_by_name($name);
        if ((int) $existing['id'] !== $id) {
            throw new ApiException('Dit kennisgebied bestaat al', 409);
        }
    }
    $updated = update_category($id, $name, $active);
    if ($updated === null) {
        throw new ApiException('Kennisgebied bestaat niet', 404);
    }
    return ['id' => $id, 'name' => $updated['name'], 'active' => (bool) $updated['active']];
}

function action_category_delete(): bool
{
    $body = read_json_body();
    $id = body_int($body, 'id', 1, PHP_INT_MAX);
    return delete_category($id);
}

function action_question_create(): array
{
    $body = read_json_body();
    [$categoryId, $text, $options, $correct, $active, $explanation] = read_question_fields($body, false);
    if ($categoryId === null || $text === null || $options === null || $correct === null) {
        throw new ApiException('Vraag is onvolledig');
    }
    return create_question($categoryId, $text, $options, $correct, $active, $explanation ?? '');
}

function action_question_update(): array
{
    $body = read_json_body();
    [$categoryId, $text, $options, $correct, $active, $explanation] = read_question_fields($body, true);
    $id = body_int($body, 'id', 1, PHP_INT_MAX);
    if ($categoryId !== null && !get_category($categoryId)) {
        throw new ApiException('Kennisgebied bestaat niet', 404);
    }
    $updated = update_question($id, $text, $options, $correct, $active, $explanation);
    if ($updated === null) {
        throw new ApiException('Vraag bestaat niet', 404);
    }
    return $updated;
}

/**
 * @return array{0: ?int, 1: ?string, 2: ?array, 3: ?int, 4: ?bool, 5: ?string}
 */
function read_question_fields(array $body, bool $isUpdate): array
{
    $categoryId = body_int($body, 'categoryId', 1, PHP_INT_MAX, !$isUpdate);
    $text = body_str($body, 'text', 400, !$isUpdate);

    // Uitleg mag expliciet een lege string zijn (uitleg wissen); daarom niet via body_str(),
    // want die zet '' om naar null en daarmee gaat 'wissen' verloren.
    $explanation = null;
    if (array_key_exists('explanation', $body) && $body['explanation'] !== null) {
        if (!is_string($body['explanation'])) {
            throw new ApiException('Uitleg moet een tekst zijn');
        }
        $explanation = trim($body['explanation']);
        if (mb_strlen($explanation) > 600) {
            throw new ApiException('Uitleg mag maximaal 600 tekens bevatten');
        }
    }

    $options = null;
    if (array_key_exists('options', $body)) {
        $raw = $body['options'];
        if (!is_array($raw) || count($raw) !== 4) {
            throw new ApiException('Een vraag heeft precies 4 antwoorden nodig');
        }
        $clean = [];
        foreach ($raw as $opt) {
            if (!is_string($opt) || trim($opt) === '' || mb_strlen(trim($opt)) > 160) {
                throw new ApiException('Alle vier de antwoorden zijn verplicht (maximaal 160 tekens)');
            }
            $clean[] = trim($opt);
        }
        $options = $clean;
    } elseif (!$isUpdate) {
        throw new ApiException('Antwoorden ontbreken');
    }

    $correct = body_int($body, 'correct', 0, 3, !$isUpdate);
    $active = null;
    if (array_key_exists('active', $body) && $body['active'] !== null) {
        $active = (bool) body_int($body, 'active', 0, 1);
    } elseif (!$isUpdate) {
        $active = true;
    }

    if ($isUpdate && $categoryId === null && $text === null && $options === null && $correct === null && $active === null && $explanation === null) {
        throw new ApiException('Geen wijzigingen opgegeven');
    }

    return [$categoryId, $text, $options, $correct, $active, $explanation];
}
