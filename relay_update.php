<?php
// relay_update.php
// Relay state update (WebSocket / Dashboard)

header("Content-Type: application/json");

$stateFile = __DIR__ . "/relay_state.json";

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "msg" => "POST only"]);
    exit;
}

// Read input (JSON or FORM)
$input = file_get_contents("php://input");
$data  = json_decode($input, true);

if (!$data) {
    $data = $_POST;
}

// Build safe relay state
$state = [
    "r1" => isset($data["r1"]) ? (int)$data["r1"] : 0,
    "r2" => isset($data["r2"]) ? (int)$data["r2"] : 0,
    "r3" => isset($data["r3"]) ? (int)$data["r3"] : 0,
    "r4" => isset($data["r4"]) ? (int)$data["r4"] : 0
];

// Save atomically
file_put_contents($stateFile, json_encode($state, JSON_UNESCAPED_SLASHES));

echo json_encode([
    "status" => "success",
    "state"  => $state
]);