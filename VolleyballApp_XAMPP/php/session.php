<?php
require_once __DIR__ . '/config.php';
$user = current_user();
json_response(['ok' => true, 'authenticated' => (bool)$user, 'user' => $user]);
