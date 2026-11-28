<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const DB_HOST = 'localhost';
const DB_NAME = 'volleyball_app';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, first_name, last_name, role, phone, email, username, status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function require_active_user(array $roles = []): array
{
    $user = current_user();
    if (!$user) {
        json_response(['ok' => false, 'message' => 'Απαιτείται σύνδεση.'], 401);
    }
    if ($user['status'] !== 'active') {
        json_response(['ok' => false, 'message' => 'Ο λογαριασμός δεν είναι ενεργός.'], 403);
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        json_response(['ok' => false, 'message' => 'Δεν έχεις δικαίωμα πρόσβασης σε αυτή τη λειτουργία.'], 403);
    }
    return $user;
}

function read_input(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($contentType, 'application/json')) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw ?: '{}', true);
        return is_array($data) ? $data : [];
    }
    if ($_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $raw = file_get_contents('php://input');
        $data = [];
        parse_str($raw ?: '', $data);
        return $data;
    }
    return $_POST;
}

function validate_user_fields(array $data, bool $forSignup = true): array
{
    $errors = [];
    $first = trim((string)($data['first_name'] ?? ''));
    $last = trim((string)($data['last_name'] ?? ''));
    $phone = trim((string)($data['phone'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $password = (string)($data['password'] ?? '');
    $confirm = (string)($data['confirm_password'] ?? '');

    if ($first === '' || preg_match('/\d/u', $first)) $errors[] = 'Το όνομα δεν πρέπει να είναι κενό ή να περιέχει ψηφίο.';
    if ($last === '' || preg_match('/\d/u', $last)) $errors[] = 'Το επίθετο δεν πρέπει να είναι κενό ή να περιέχει ψηφίο.';
    if (!preg_match('/^\d{10}$/', $phone)) $errors[] = 'Το τηλέφωνο πρέπει να αποτελείται από 10 ακριβώς ψηφία.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Το email δεν έχει σωστή μορφή.';

    if ($forSignup || $password !== '' || $confirm !== '') {
        if (strlen($password) < 5 || !preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'Το password πρέπει να έχει τουλάχιστον 5 χαρακτήρες και ένα σύμβολο.';
        }
        if ($password !== $confirm) $errors[] = 'Το confirm-password πρέπει να είναι ίδιο με το password.';
    }
    return $errors;
}

function normalize_players(array $players): array
{
    $normalized = [];
    foreach ($players as $idx => $player) {
        if (!is_array($player)) continue;
        $normalized[] = [
            'jersey_number' => (int)($player['jersey_number'] ?? ($idx + 1)),
            'first_name' => trim((string)($player['first_name'] ?? '')),
            'last_name' => trim((string)($player['last_name'] ?? '')),
            'position' => trim((string)($player['position'] ?? '')),
            'birthdate' => trim((string)($player['birthdate'] ?? '')) ?: null,
        ];
    }
    return $normalized;
}
