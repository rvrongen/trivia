<?php
declare(strict_types=1);

class ApiException extends RuntimeException
{
    private int $status;

    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }

    public function getStatus(): int
    {
        return $this->status;
    }
}

function out(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $message, int $status = 400): void
{
    out(['error' => $message], $status);
}

function require_method(string $expected): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (strtoupper($method) !== strtoupper($expected)) {
        throw new ApiException('Methode niet toegestaan', 405);
    }
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new ApiException('Ongeldige JSON in verzoek', 400);
    }
    return $data;
}

function body_str(array $body, string $key, int $maxLen, bool $required = true): ?string
{
    if (!isset($body[$key]) || !is_string($body[$key])) {
        if ($required) {
            throw new ApiException("Veld '$key' ontbreekt of is ongeldig");
        }
        return null;
    }
    $value = trim($body[$key]);
    if ($value === '') {
        if ($required) {
            throw new ApiException("Veld '$key' mag niet leeg zijn");
        }
        return null;
    }
    if (mb_strlen($value) > $maxLen) {
        throw new ApiException("Veld '$key' is te lang (maximaal $maxLen tekens)");
    }
    return $value;
}

function body_int(array $body, string $key, int $min, int $max, bool $required = true): ?int
{
    if (!array_key_exists($key, $body) || $body[$key] === null || $body[$key] === '') {
        if ($required) {
            throw new ApiException("Veld '$key' ontbreekt");
        }
        return null;
    }
    $value = $body[$key];
    if (is_string($value)) {
        $value = trim($value);
        if (!ctype_digit($value)) {
            throw new ApiException("Veld '$key' moet een geheel getal zijn");
        }
        $value = (int) $value;
    }
    if (!is_int($value) && !is_float($value)) {
        throw new ApiException("Veld '$key' moet een geheel getal zijn");
    }
    $int = (int) $value;
    if ($int < $min || $int > $max) {
        throw new ApiException("Veld '$key' moet tussen $min en $max liggen");
    }
    return $int;
}

function is_admin(): bool
{
    return !empty($_SESSION['trivia_admin']);
}

function require_admin(): void
{
    if (!is_admin()) {
        throw new ApiException('Niet ingelogd', 401);
    }
}
