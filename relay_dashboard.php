<?php
$stateFile = __DIR__ . "/relay_state.json";

// Safe read
if (!file_exists($stateFile)) {
    $state = ["r1"=>0,"r2"=>0,"r3"=>0,"r4"=>0];
    file_put_contents($stateFile, json_encode($state));
} else {
    $state = json_decode(file_get_contents($stateFile), true);
    if (!is_array($state)) {
        $state = ["r1"=>0,"r2"=>0,"r3"=>0,"r4"=>0];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Yarana Relay Dashboard</title>
<style>
body {
  font-family: Arial, sans-serif;
  background:#0f172a;
  color:#fff;
  text-align:center;
}
.container {
  max-width:420px;
  margin:40px auto;
}
.card {
  background:#020617;
  padding:20px;
  border-radius:12px;
  margin-bottom:15px;
}
.relay {
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin:12px 0;
}
button {
  padding:8px 16px;
  border:none;
  border-radius:8px;
  cursor:pointer;
  font-size:14px;
  min-width:70px;
  transition: all 0.2s ease;
}
.on { background:#16a34a; color:#fff; }
.off { background:#dc2626; color:#fff; }
.status {
  margin-top:10px;
  font-size:13px;
  opacity:0.85;
}
</style>
</head>
<body>

<div class="container">
  <h2>🔌 Yarana Relay Control</h2>

  <div class="card">
    <?php for ($i=1; $i<=4; $i++): ?>
    <div class="relay">
      <span>Relay <?= $i ?></span>
      <button
        id="btn<?= $i ?>"
        class="<?= $state["r$i"] ? 'on' : 'off' ?>"
        onclick="toggleRelay(<?= $i ?>)">
        <?= $state["r$i"] ? 'ON' : 'OFF' ?>
      </button>
    </div>
    <?php endfor; ?>
  </div>

  <div class="status" id="status">Live sync active</div>
</div>

<script>
let lastState = { r1:0, r2:0, r3:0, r4:0 };

// 🔁 APPLY STATE TO BUTTONS
function applyState(state) {
  for (let i = 1; i <= 4; i++) {
    const btn = document.getElementById("btn" + i);
    const key = "r" + i;

    if (!btn || typeof state[key] === "undefined") continue;

    if (state[key] == 1) {
      btn.classList.remove("off");
      btn.classList.add("on");
      btn.innerText = "ON";
    } else {
      btn.classList.remove("on");
      btn.classList.add("off");
      btn.innerText = "OFF";
    }
  }

  // deep copy (important)
  lastState = JSON.parse(JSON.stringify(state));
}

// 🔁 POLL SERVER EVERY 2 SECONDS
function syncState() {
  fetch("./relay_state.php?_=" + Date.now())
    .then(res => res.json())
    .then(state => {
      applyState(state);
    })
    .catch(err => {
      console.error("Sync error:", err);
    });
}

// 🔘 TOGGLE RELAY (SEND FULL STATE 🔥)
function toggleRelay(relay) {

  // toggle locally
  lastState["r" + relay] = lastState["r" + relay] ? 0 : 1;

  const data = new FormData();
  data.append("r1", lastState.r1);
  data.append("r2", lastState.r2);
  data.append("r3", lastState.r3);
  data.append("r4", lastState.r4);

  document.getElementById("status").innerText = "Updating...";

  fetch("./relay_update.php", {
    method: "POST",
    body: data
  })
  .then(res => res.json())
  .then(() => {
    document.getElementById("status").innerText = "Updated";
    applyState(lastState);   // instant UI update
  })
  .catch(err => {
    console.error(err);
    document.getElementById("status").innerText = "Error updating";
  });
}

// 🚀 START AUTO SYNC
syncState();
setInterval(syncState, 2000);
</script>
</body>
</html>