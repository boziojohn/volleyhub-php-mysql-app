<?php
require_once __DIR__ . '/config.php';
$user = require_active_user(['admin', 'club_admin', 'referee']);
$data = $_POST;
$errors = validate_user_fields($data, false);
if ($errors) json_response(['ok' => false, 'message' => implode(' ', $errors)], 422);
$params = [
    trim((string)$data['first_name']),
    trim((string)$data['last_name']),
    trim((string)$data['phone']),
    trim((string)$data['email'])
];
$sql = 'UPDATE users SET first_name=?, last_name=?, phone=?, email=?';
if (!empty($data['password'])) {
    $sql .= ', password_hash=?';
    $params[] = password_hash((string)$data['password'], PASSWORD_DEFAULT);
}
$sql .= ' WHERE id=?';
$params[] = $user['id'];
$stmt = db()->prepare($sql);
$stmt->execute($params);
json_response(['ok' => true, 'message' => 'Το προφίλ ενημερώθηκε.']);
