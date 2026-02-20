<?php
// relay_update.php
// Relay state update (WebSocket / Dashboard)
// ✅ FIXED: Partial update support (no relay auto-off)

header("Content-Type: application/json");

$stateFile = __DIR__ . "/relay_state.json";

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "msg" => "POST only"]);
    exit;
}

/* 1️⃣ Load existing state (IMPORTANT FIX) */
if (file_exists($stateFile)) {
    $state = json_decode(file_get_contents($stateFile), true);
}

if (!is_array($state)) {
    $state = [
        "r1" => 0,
        "r2" => 0,
        "r3" => 0,
        "r4" => 0
    ];
}

/* 2️⃣ Read input (JSON or FORM) */
$input = file_get_contents("php://input");
$data  = json_decode($input, true);

if (!is_array($data)) {
    $data = $_POST;
}

/* 3️⃣ Update ONLY sent keys (CORE FIX) */
foreach (["r1","r2","r3","r4"] as $key) {
    if (isset($data[$key])) {
        $state[$key] = ((int)$data[$key] === 1) ? 1 : 0;
    }
}

/* 4️⃣ Save updated state */
file_put_contents($stateFile, json_encode($state, JSON_UNESCAPED_SLASHES));

/* 5️⃣ Response (unchanged format) */
echo json_encode([
    "status" => "success",
    "state"  => $state
]);