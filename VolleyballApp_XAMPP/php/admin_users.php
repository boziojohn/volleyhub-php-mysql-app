<?php
require_once __DIR__ . '/config.php';
require_active_user(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    if ($id <= 0 || !in_array($action, ['activate', 'reject'], true)) json_response(['ok' => false, 'message' => 'Μη έγκυρα δεδομένα.'], 422);
    $status = $action === 'activate' ? 'active' : 'rejected';
    db()->prepare('UPDATE users SET status=? WHERE id=? AND role <> "admin"')->execute([$status, $id]);
    json_response(['ok' => true, 'message' => $status === 'active' ? 'Ο χρήστης ενεργοποιήθηκε.' : 'Ο χρήστης απορρίφθηκε.']);
}
$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';
$where = [];
$params = [];
if ($role !== '') { $where[] = 'role = ?'; $params[] = $role; }
if ($status !== '') { $where[] = 'status = ?'; $params[] = $status; }
$sql = 'SELECT id, first_name, last_name, role, phone, email, username, status FROM users';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY FIELD(status, "pending", "active", "rejected"), role, last_name';
$stmt = db()->prepare($sql);
$stmt->execute($params);
json_response(['ok' => true, 'users' => $stmt->fetchAll()]);
