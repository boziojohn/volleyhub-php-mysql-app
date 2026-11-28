<?php
require_once __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok' => false, 'message' => 'Μη επιτρεπτή μέθοδος.'], 405);
$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch();
if (!$user || !password_verify($password, $user['password_hash'])) {
    json_response(['ok' => false, 'message' => 'Λάθος username ή password.'], 401);
}
if ($user['status'] !== 'active') {
    json_response(['ok' => false, 'message' => 'Ο λογαριασμός είναι ' . $user['status'] . ' και δεν μπορεί ακόμη να συνδεθεί.'], 403);
}
$_SESSION['user_id'] = (int)$user['id'];
json_response(['ok' => true, 'message' => 'Η σύνδεση ολοκληρώθηκε επιτυχώς.']);
