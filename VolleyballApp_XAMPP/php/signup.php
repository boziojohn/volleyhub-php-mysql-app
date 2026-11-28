<?php
require_once __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok' => false, 'message' => 'Μη επιτρεπτή μέθοδος.'], 405);
$data = $_POST;
$role = (string)($data['role'] ?? '');
$username = trim((string)($data['username'] ?? ''));
$errors = validate_user_fields($data, true);
if (!in_array($role, ['club_admin', 'referee'], true)) $errors[] = 'Πρέπει να επιλεγεί ρόλος διαχειριστή συλλόγου ή διαιτητή.';
if ($username === '' || preg_match('/\s/', $username)) $errors[] = 'Το username δεν πρέπει να είναι κενό ή να περιέχει κενό χαρακτήρα.';
$stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
$stmt->execute([$username]);
if ((int)$stmt->fetchColumn() > 0) $errors[] = 'Υπάρχει ήδη εγγεγραμμένος χρήστης με αυτό το username.';
if ($errors) json_response(['ok' => false, 'message' => implode(' ', $errors)], 422);

$stmt = db()->prepare('INSERT INTO users (first_name, last_name, role, phone, email, username, password_hash, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([
    trim((string)$data['first_name']),
    trim((string)$data['last_name']),
    $role,
    trim((string)$data['phone']),
    trim((string)$data['email']),
    $username,
    password_hash((string)$data['password'], PASSWORD_DEFAULT),
    'pending'
]);
json_response(['ok' => true, 'message' => 'Η εγγραφή ολοκληρώθηκε και βρίσκεται σε αναμονή μέχρι την αποδοχή από τον διαχειριστή συστήματος.']);
