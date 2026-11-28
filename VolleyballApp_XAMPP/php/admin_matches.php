<?php
require_once __DIR__ . '/config.php';
require_active_user(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    if ($id <= 0 || !in_array($action, ['validate', 'reject'], true)) json_response(['ok' => false, 'message' => 'Μη έγκυρα δεδομένα.'], 422);
    if ($action === 'validate') {
        db()->prepare('UPDATE matches SET status="valid", updated_at=NOW() WHERE id=? AND status="pending"')->execute([$id]);
        json_response(['ok' => true, 'message' => 'Το αποτέλεσμα επικυρώθηκε και επηρεάζει πλέον τη βαθμολογία.']);
    }
    db()->prepare('UPDATE matches SET status="none", home_sets=NULL, away_sets=NULL, set1_home=NULL, set1_away=NULL, set2_home=NULL, set2_away=NULL, set3_home=NULL, set3_away=NULL, set4_home=NULL, set4_away=NULL, set5_home=NULL, set5_away=NULL, submitted_by=NULL, updated_at=NOW() WHERE id=?')->execute([$id]);
    json_response(['ok' => true, 'message' => 'Το αποτέλεσμα ακυρώθηκε και ο αγώνας επέστρεψε χωρίς αποτέλεσμα.']);
}
$status = $_GET['status'] ?? '';
$params = [];
$where = [];
if ($status !== '') { $where[] = 'm.status = ?'; $params[] = $status; }
$sql = 'SELECT m.*, ht.name AS home_team_name, at.name AS away_team_name FROM matches m JOIN clubs ht ON ht.id=m.home_team_id JOIN clubs at ON at.id=m.away_team_id';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY m.round_number, m.id';
$stmt = db()->prepare($sql);
$stmt->execute($params);
json_response(['ok' => true, 'matches' => $stmt->fetchAll()]);
