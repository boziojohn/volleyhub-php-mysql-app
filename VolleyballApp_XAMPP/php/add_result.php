<?php
require_once __DIR__ . '/config.php';
$user = require_active_user(['referee', 'admin']);
$matchId = (int)($_POST['match_id'] ?? 0);
if ($matchId <= 0) json_response(['ok' => false, 'message' => 'Πρέπει να επιλεγεί αγώνας.'], 422);
$stmt = db()->prepare('SELECT * FROM matches WHERE id = ? LIMIT 1');
$stmt->execute([$matchId]);
$match = $stmt->fetch();
if (!$match) json_response(['ok' => false, 'message' => 'Δεν βρέθηκε ο αγώνας.'], 404);
if ($match['status'] !== 'none' && $user['role'] !== 'admin') {
    json_response(['ok' => false, 'message' => 'Ο αγώνας έχει ήδη αποτέλεσμα ή εκκρεμεί επικύρωση.'], 403);
}
$homeSets = 0;
$awaySets = 0;
$setValues = [];
for ($i = 1; $i <= 5; $i++) {
    $hRaw = $_POST["set{$i}_home"] ?? '';
    $aRaw = $_POST["set{$i}_away"] ?? '';
    if ($hRaw === '' && $aRaw === '') {
        $setValues["set{$i}_home"] = null;
        $setValues["set{$i}_away"] = null;
        continue;
    }
    if ($hRaw === '' || $aRaw === '') json_response(['ok' => false, 'message' => "Συμπλήρωσε και τα δύο σκορ για το set {$i}."], 422);
    $h = (int)$hRaw; $a = (int)$aRaw;
    if ($h === $a) json_response(['ok' => false, 'message' => 'Δεν επιτρέπεται ισοπαλία σε set.'], 422);
    if ($h > $a) $homeSets++; else $awaySets++;
    $setValues["set{$i}_home"] = $h;
    $setValues["set{$i}_away"] = $a;
}
if (!(($homeSets === 3 && $awaySets < 3) || ($awaySets === 3 && $homeSets < 3))) {
    json_response(['ok' => false, 'message' => 'Το τελικό σκορ στα σετ πρέπει να είναι 3-0, 3-1, 3-2, 2-3, 1-3 ή 0-3.'], 422);
}
$sql = 'UPDATE matches SET status="pending", home_sets=?, away_sets=?, set1_home=?, set1_away=?, set2_home=?, set2_away=?, set3_home=?, set3_away=?, set4_home=?, set4_away=?, set5_home=?, set5_away=?, submitted_by=?, updated_at=NOW() WHERE id=?';
$params = [$homeSets, $awaySets,
    $setValues['set1_home'], $setValues['set1_away'], $setValues['set2_home'], $setValues['set2_away'],
    $setValues['set3_home'], $setValues['set3_away'], $setValues['set4_home'], $setValues['set4_away'],
    $setValues['set5_home'], $setValues['set5_away'], $user['id'], $matchId
];
db()->prepare($sql)->execute($params);
json_response(['ok' => true, 'message' => 'Το αποτέλεσμα αποθηκεύτηκε σε αναμονή και αναμένει επικύρωση από τον διαχειριστή συστήματος.']);
