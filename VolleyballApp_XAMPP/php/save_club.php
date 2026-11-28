<?php
require_once __DIR__ . '/club_repository.php';
$user = require_active_user(['club_admin', 'admin']);
$data = $_POST;
$id = !empty($data['id']) ? (int)$data['id'] : null;
try {
    if ($user['role'] === 'club_admin') {
        $existing = fetch_clubs(null, (int)$user['id']);
        if (!$id && count($existing) >= 1) {
            json_response(['ok' => false, 'message' => 'Κάθε διαχειριστής συλλόγου μπορεί να προσθέσει μόνο έναν σύλλογο. Μπορείς να επεξεργαστείς τον υπάρχοντα.'], 403);
        }
        if ($id) {
            $club = fetch_club($id);
            if (!$club || (int)$club['owner_user_id'] !== (int)$user['id']) {
                json_response(['ok' => false, 'message' => 'Δεν μπορείς να επεξεργαστείς αυτόν τον σύλλογο.'], 403);
            }
        }
    }
    $ownerId = $id ? null : (int)$user['id'];
    $clubId = save_club_data($data, $ownerId, $id);
    json_response(['ok' => true, 'message' => 'Ο σύλλογος αποθηκεύτηκε επιτυχώς.', 'club_id' => $clubId]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'message' => 'Σφάλμα αποθήκευσης: ' . $e->getMessage()], 500);
}
