<?php
require_once __DIR__ . '/config.php';
$teams = db()->query('SELECT id, name, logo FROM clubs ORDER BY name ASC')->fetchAll();
$standings = [];
foreach ($teams as $team) {
    $standings[(int)$team['id']] = [
        'id' => (int)$team['id'], 'name' => $team['name'], 'logo' => $team['logo'],
        'points' => 0, 'played' => 0, 'wins' => 0, 'losses' => 0, 'sets_for' => 0, 'sets_against' => 0
    ];
}
$matches = db()->query('SELECT * FROM matches WHERE status = "valid"')->fetchAll();
foreach ($matches as $m) {
    $home = (int)$m['home_team_id']; $away = (int)$m['away_team_id'];
    if (!isset($standings[$home], $standings[$away])) continue;
    $hs = (int)$m['home_sets']; $as = (int)$m['away_sets'];
    $standings[$home]['played']++; $standings[$away]['played']++;
    $standings[$home]['sets_for'] += $hs; $standings[$home]['sets_against'] += $as;
    $standings[$away]['sets_for'] += $as; $standings[$away]['sets_against'] += $hs;
    if ($hs > $as) {
        $standings[$home]['wins']++; $standings[$away]['losses']++;
        if ($as === 2) { $standings[$home]['points'] += 2; $standings[$away]['points'] += 1; }
        else { $standings[$home]['points'] += 3; }
    } else {
        $standings[$away]['wins']++; $standings[$home]['losses']++;
        if ($hs === 2) { $standings[$away]['points'] += 2; $standings[$home]['points'] += 1; }
        else { $standings[$away]['points'] += 3; }
    }
}
$result = array_values($standings);
usort($result, function($a, $b) {
    return [$b['points'], $b['wins'], ($b['sets_for'] - $b['sets_against']), $a['name']] <=> [$a['points'], $a['wins'], ($a['sets_for'] - $a['sets_against']), $b['name']];
});
json_response(['ok' => true, 'standings' => $result]);
