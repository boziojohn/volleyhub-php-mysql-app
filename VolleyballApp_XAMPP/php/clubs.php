<?php
require_once __DIR__ . '/club_repository.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        if (isset($_GET['mine'])) {
            $user = require_active_user(['club_admin', 'admin']);
            if ($user['role'] === 'admin') {
                json_response(['ok' => true, 'club' => null]);
            }
            $clubs = fetch_clubs(null, (int)$user['id']);
            json_response(['ok' => true, 'club' => $clubs[0] ?? null]);
        }

        if (isset($_GET['id'])) {
            $club = fetch_club((int)$_GET['id']);
            if (!$club) {
                json_response(['ok' => false, 'message' => 'Δεν βρέθηκε σύλλογος.'], 404);
            }
            json_response(['ok' => true, 'club' => $club]);
        }

        json_response(['ok' => true, 'clubs' => fetch_clubs()]);
    }

    if ($method === 'POST') {
        $data = read_input();
        $clubId = save_club_data($data, null, null);
        json_response([
            'ok' => true,
            'message' => 'Ο σύλλογος προστέθηκε μέσω του REST API.',
            'club_id' => $clubId
        ], 201);
    }

    if ($method === 'PUT') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_response(['ok' => false, 'message' => 'Απαιτείται id συλλόγου.'], 422);
        }
        $data = read_input();
        save_club_data($data, null, $id);
        json_response([
            'ok' => true,
            'message' => 'Ο σύλλογος τροποποιήθηκε μέσω του REST API.',
            'club_id' => $id
        ]);
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_response(['ok' => false, 'message' => 'Απαιτείται id συλλόγου.'], 422);
        }
        delete_club_data($id);
        json_response(['ok' => true, 'message' => 'Ο σύλλογος διαγράφηκε μέσω του REST API.']);
    }

    json_response(['ok' => false, 'message' => 'Μη επιτρεπτή μέθοδος.'], 405);
} catch (Throwable $e) {
    json_response(['ok' => false, 'message' => 'Σφάλμα: ' . $e->getMessage()], 500);
}
