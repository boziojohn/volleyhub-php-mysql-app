<?php
require_once __DIR__ . '/config.php';
$status = $_GET['status'] ?? null;
$params = [];
$where = [];
if ($status !== null && $status !== '') {
    $where[] = 'm.status = ?';
    $params[] = $status;
}
$sql = 'SELECT m.*, ht.name AS home_team_name, ht.logo AS home_logo, at.name AS away_team_name, at.logo AS away_logo,
               u.username AS submitted_by_username
        FROM matches m
        JOIN clubs ht ON ht.id = m.home_team_id
        JOIN clubs at ON at.id = m.away_team_id
        LEFT JOIN users u ON u.id = m.submitted_by';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY m.round_number ASC, m.match_date ASC, m.id ASC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
json_response(['ok' => true, 'matches' => $stmt->fetchAll()]);
