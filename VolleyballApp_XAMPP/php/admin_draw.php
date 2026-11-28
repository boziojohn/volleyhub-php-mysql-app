<?php
require_once __DIR__ . '/config.php';
require_active_user(['admin']);
$clubs = db()->query('SELECT id FROM clubs ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
$n = count($clubs);
if ($n < 2 || $n % 2 !== 0) json_response(['ok' => false, 'message' => 'Χρειάζεται άρτιος αριθμός ομάδων μεγαλύτερος ή ίσος του 2.'], 422);

$fixed = array_shift($clubs);
$rotating = array_values($clubs);
$rounds = [];
for ($r = 1; $r <= $n - 1; $r++) {
    $arr = array_merge([$fixed], $rotating);
    $pairs = [];
    for ($i = 0; $i < $n / 2; $i++) {
        $a = $arr[$i];
        $b = $arr[$n - 1 - $i];
        if ($r % 2 === 0) $pairs[] = [$b, $a]; else $pairs[] = [$a, $b];
    }
    $rounds[$r] = $pairs;
    array_unshift($rotating, array_pop($rotating));
}

db()->beginTransaction();
try {
    db()->exec('DELETE FROM matches');
    $stmt = db()->prepare('INSERT INTO matches (round_number, match_date, home_team_id, away_team_id, status) VALUES (?, ?, ?, ?, "none")');
    $today = new DateTimeImmutable('next Sunday');
    foreach ($rounds as $roundNo => $pairs) {
        $date = $today->modify('+' . ($roundNo - 1) . ' weeks')->format('Y-m-d');
        foreach ($pairs as $pair) $stmt->execute([$roundNo, $date, $pair[0], $pair[1]]);
    }
    foreach ($rounds as $roundNo => $pairs) {
        $secondRound = $roundNo + $n - 1;
        $date = $today->modify('+' . ($secondRound - 1) . ' weeks')->format('Y-m-d');
        foreach ($pairs as $pair) $stmt->execute([$secondRound, $date, $pair[1], $pair[0]]);
    }
    db()->commit();
    json_response(['ok' => true, 'message' => "Δημιουργήθηκαν " . (2 * ($n - 1)) . " αγωνιστικές για {$n} ομάδες."]);
} catch (Throwable $e) {
    db()->rollBack();
    json_response(['ok' => false, 'message' => 'Σφάλμα κλήρωσης: ' . $e->getMessage()], 500);
}
