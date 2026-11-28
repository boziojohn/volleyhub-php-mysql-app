<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

function fetch_clubs(?int $id = null, ?int $ownerId = null): array
{
    $sql = 'SELECT c.*, u.username AS owner_username FROM clubs c LEFT JOIN users u ON u.id = c.owner_user_id';
    $where = [];
    $params = [];
    if ($id !== null) { $where[] = 'c.id = ?'; $params[] = $id; }
    if ($ownerId !== null) { $where[] = 'c.owner_user_id = ?'; $params[] = $ownerId; }
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY c.name ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $clubs = $stmt->fetchAll();

    if (!$clubs) return [];
    $ids = array_column($clubs, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $pstmt = db()->prepare("SELECT * FROM players WHERE club_id IN ($in) ORDER BY club_id, jersey_number");
    $pstmt->execute($ids);
    $playersByClub = [];
    foreach ($pstmt->fetchAll() as $p) {
        $playersByClub[$p['club_id']][] = $p;
    }
    foreach ($clubs as &$club) {
        $club['players'] = $playersByClub[$club['id']] ?? [];
    }
    return $clubs;
}

function fetch_club(int $id): ?array
{
    $clubs = fetch_clubs($id);
    return $clubs[0] ?? null;
}

function save_uploaded_image(string $fieldName, string $fallback): string
{
    if (empty($_FILES[$fieldName]) || ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $fallback;
    }

    $file = $_FILES[$fieldName];

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        json_response(['ok' => false, 'message' => 'Αποτυχία upload εικόνας. Κωδικός σφάλματος: ' . (int)$file['error']], 422);
    }

    if (empty($file['tmp_name']) || !is_file($file['tmp_name'])) {
        json_response(['ok' => false, 'message' => 'Δεν βρέθηκε το προσωρινό αρχείο upload.'], 422);
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp'
    ];

    $type = mime_content_type($file['tmp_name']);
    if (!isset($allowed[$type])) {
        json_response(['ok' => false, 'message' => 'Επιτρέπονται μόνο αρχεία εικόνας jpg, png, gif ή webp.'], 422);
    }

    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'media' . DIRECTORY_SEPARATOR . 'uploads';

    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            json_response(['ok' => false, 'message' => 'Δεν ήταν δυνατή η δημιουργία του φακέλου media/uploads.'], 500);
        }
    }

    @chmod($uploadDir, 0777);

    if (!is_writable($uploadDir)) {
        json_response([
            'ok' => false,
            'message' => 'Ο φάκελος media/uploads δεν έχει δικαιώματα εγγραφής. Δώσε δικαιώματα εγγραφής στον φάκελο uploads.'
        ], 500);
    }

    $filename = $fieldName . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$type];
    $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    $saved = move_uploaded_file($file['tmp_name'], $target);


    if (!$saved && is_uploaded_file($file['tmp_name'])) {
        $saved = copy($file['tmp_name'], $target);
    }

    if (!$saved || !file_exists($target)) {
        json_response(['ok' => false, 'message' => 'Δεν ήταν δυνατή η αποθήκευση του αρχείου στον φάκελο media/uploads.'], 500);
    }

    @chmod($target, 0666);

    return 'media/uploads/' . $filename;
}

function save_club_data(array $data, ?int $ownerId, ?int $id = null): int
{
    $name = trim((string)($data['name'] ?? ''));
    $coach = trim((string)($data['coach'] ?? ''));
    $website = trim((string)($data['website'] ?? ''));
    $videoUrl = trim((string)($data['video_url'] ?? ''));
    $logo = trim((string)($data['logo'] ?? ''));
    $photo = trim((string)($data['photo'] ?? ''));
    $logo = save_uploaded_image('logo_file', $logo);
    $photo = save_uploaded_image('photo_file', $photo);

    if ($logo === '') {
        json_response(['ok' => false, 'message' => 'Πρέπει να επιλέξεις αρχείο λογότυπου ομάδας.'], 422);
    }

    if ($photo === '') {
        json_response(['ok' => false, 'message' => 'Πρέπει να επιλέξεις αρχείο φωτογραφίας ομάδας.'], 422);
    }
    $players = normalize_players($data['players'] ?? []);

    if ($name === '') json_response(['ok' => false, 'message' => 'Το όνομα ομάδας είναι υποχρεωτικό.'], 422);
    if ($coach === '') json_response(['ok' => false, 'message' => 'Ο προπονητής είναι υποχρεωτικός.'], 422);
    if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) json_response(['ok' => false, 'message' => 'Το site δεν έχει σωστή μορφή URL.'], 422);
    if ($videoUrl !== '' && preg_match('/^https?:\/\//i', $videoUrl) && !filter_var($videoUrl, FILTER_VALIDATE_URL)) {
        json_response(['ok' => false, 'message' => 'Ο σύνδεσμος βίντεο δεν έχει σωστή μορφή URL.'], 422);
    }
    if (count($players) < 12) json_response(['ok' => false, 'message' => 'Πρέπει να καταχωρηθούν 12 παίκτες/παίκτριες.'], 422);

    $today = new DateTimeImmutable('today');
    foreach ($players as $idx => $player) {
        $birthdate = $player['birthdate'] ?? null;
        if ($birthdate === null || $birthdate === '') continue;
        $birth = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$birthdate);
        $errors = DateTimeImmutable::getLastErrors();
        $hasDateError = is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0);
        if (!$birth || $hasDateError) {
            json_response(['ok' => false, 'message' => 'Η ημερομηνία γέννησης παίκτη/παίκτριας δεν έχει σωστή μορφή.'], 422);
        }
        if ($birth > $today) {
            json_response(['ok' => false, 'message' => 'Η ημερομηνία γέννησης παίκτη/παίκτριας δεν μπορεί να είναι μεταγενέστερη από τη σημερινή.'], 422);
        }
    }

    db()->beginTransaction();
    try {
        if ($id) {
            $stmt = db()->prepare('UPDATE clubs SET name=?, logo=?, photo=?, coach=?, website=?, video_url=?, updated_at=NOW() WHERE id=?');
            $stmt->execute([$name, $logo, $photo, $coach, $website, $videoUrl ?: null, $id]);
            $clubId = $id;
            db()->prepare('DELETE FROM players WHERE club_id = ?')->execute([$clubId]);
        } else {
            $stmt = db()->prepare('INSERT INTO clubs (name, logo, photo, coach, website, video_url, owner_user_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$name, $logo, $photo, $coach, $website, $videoUrl ?: null, $ownerId]);
            $clubId = (int)db()->lastInsertId();
        }
        $pstmt = db()->prepare('INSERT INTO players (club_id, jersey_number, first_name, last_name, position, birthdate) VALUES (?, ?, ?, ?, ?, ?)');
        foreach (array_slice($players, 0, 12) as $p) {
            $pstmt->execute([$clubId, $p['jersey_number'], $p['first_name'], $p['last_name'], $p['position'], $p['birthdate']]);
        }
        db()->commit();
        return $clubId;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

function delete_club_data(int $id): void
{
    $stmt = db()->prepare('DELETE FROM clubs WHERE id = ?');
    $stmt->execute([$id]);
}
