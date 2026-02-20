<?php
// relay_state.php
// FAST read for ESP32 (NO HTML, NO DB)

header("Content-Type: application/json");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$stateFile = __DIR__ . "/relay_state.json";

if (!file_exists($stateFile)) {
    echo json_encode(["r1"=>0,"r2"=>0,"r3"=>0,"r4"=>0]);
    exit;
}

readfile($stateFile);