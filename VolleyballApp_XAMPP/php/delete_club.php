<?php
require_once __DIR__ . '/club_repository.php';
$user = require_active_user(['club_admin', 'admin']);
$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) json_response(['ok' => false, 'message' => 'Μη έγκυρο id συλλόγου.'], 422);
$club = fetch_club($id);
if (!$club) json_response(['ok' => false, 'message' => 'Δεν βρέθηκε σύλλογος.'], 404);
if ($user['role'] !== 'admin' && (int)$club['owner_user_id'] !== (int)$user['id']) {
    json_response(['ok' => false, 'message' => 'Δεν μπορείς να διαγράψεις αυτόν τον σύλλογο.'], 403);
}
delete_club_data($id);
json_response(['ok' => true, 'message' => 'Ο σύλλογος διαγράφηκε.']);
