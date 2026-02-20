/*
 ==========================================================
  🔥 FINAL OPTIMIZED FAST CODE
  ESP32 + A7670C + HTTP + RELAYS
 ==========================================================
  ✔ Plain HTTP (NO HTTPS)
  ✔ Fast Polling (~600ms)
  ✔ Signal Check Optimized (5 sec, non-blocking)
  ✔ No HTTP + CSQ collision
  ✔ Auto Recover
  ✔ Safe Boot
 ==========================================================
*/

#include <HardwareSerial.h>
#include <ArduinoJson.h>

HardwareSerial gsm(1);

// ================= PIN CONFIG =================
#define GSM_RX   5
#define GSM_TX   4

#define RELAY1   23
#define RELAY2   22
#define RELAY3   21
#define RELAY4   19

// ================= NETWORK =================
const char* APN = "airtelgprs.com";
const char* URL = "http://spinsx.online/smart/relay_state.php";

// ================= TIMING =================
const unsigned long POLL_INTERVAL   = 600;   // HTTP polling
const unsigned long SIGNAL_INTERVAL = 5000;  // CSQ every 5 sec

unsigned long lastPoll   = 0;
unsigned long lastSignal = 0;

// ================= DEBUG =================
void dbg(String s) {
  Serial.println(s);
  Serial.flush();
}

// ================= READ GSM =================
String readGSM(unsigned long timeout = 2000) {
  unsigned long start = millis();
  String resp = "";

  while (millis() - start < timeout) {
    while (gsm.available()) {
      resp += (char)gsm.read();
      start = millis();
    }
  }
  return resp;
}

// ================= SEND AT =================
String sendAT(String cmd, unsigned long wait = 2000) {
  while (gsm.available()) gsm.read();

  dbg("➡️ AT: " + cmd);
  gsm.println(cmd);

  String r = readGSM(wait);

  dbg("⬅️ RESP:");
  dbg(r);
  dbg("------------------");

  return r;
}

// ================= LTE INIT =================
bool initLTE() {

  sendAT("AT");
  sendAT("ATE0");
  sendAT("AT+CFUN=1");

  sendAT("AT+CPIN?");
  sendAT("AT+CREG?");
  sendAT("AT+CGREG?");

  sendAT("AT+CGDCONT=1,\"IP\",\"" + String(APN) + "\"");
  sendAT("AT+CGATT=1", 4000);
  sendAT("AT+CGACT=1,1", 4000);

  String ip = sendAT("AT+CGPADDR=1", 3000);
  if (ip.indexOf('.') == -1) {
    dbg("❌ NO IP");
    return false;
  }

  dbg("✅ LTE READY");
  return true;
}

// ================= HTTP INIT =================
void initHTTP() {
  sendAT("AT+HTTPTERM");
  sendAT("AT+HTTPINIT");
  sendAT("AT+HTTPPARA=\"URL\",\"" + String(URL) + "\"");
  dbg("🌐 HTTP READY");
}

// ================= HTTP GET =================
String httpGET() {

  gsm.println("AT+HTTPACTION=0");

  String act = readGSM(8000);
  int p = act.indexOf("+HTTPACTION:");
  if (p == -1) return "";

  String sub = act.substring(p);
  int c1 = sub.indexOf(',');
  int c2 = sub.indexOf(',', c1 + 1);

  int status = sub.substring(c1 + 1, c2).toInt();
  int len    = sub.substring(c2 + 1).toInt();

  dbg("📡 HTTP STATUS=" + String(status) + " LEN=" + String(len));

  if (status != 200 || len <= 0) return "";

  String r = sendAT("AT+HTTPREAD=0," + String(len), 4000);

  int s = r.indexOf('{');
  int e = r.lastIndexOf('}');
  if (s >= 0 && e > s) {
    return r.substring(s, e + 1);
  }

  return "";
}

// ================= APPLY RELAYS =================
void applyRelays(String json) {

  StaticJsonDocument<128> doc;
  if (deserializeJson(doc, json)) {
    dbg("❌ JSON PARSE ERROR");
    return;
  }

  digitalWrite(RELAY1, doc["r1"] | 0);
  digitalWrite(RELAY2, doc["r2"] | 0);
  digitalWrite(RELAY3, doc["r3"] | 0);
  digitalWrite(RELAY4, doc["r4"] | 0);

  dbg("🔌 RELAYS UPDATED");
}

// ================= SIGNAL CHECK (OPTIMIZED) =================
void checkSignal() {

  // Short, non-blocking CSQ
  gsm.println("AT+CSQ");
  String r = readGSM(500);

  int p = r.indexOf("+CSQ:");
  if (p == -1) return;

  int comma = r.indexOf(',', p);
  int csq = r.substring(p + 6, comma).toInt();

  if (csq == 99) {
    dbg("📶 SIGNAL: UNKNOWN");
  } else if (csq < 10) {
    dbg("📶 SIGNAL: ❌ VERY WEAK (" + String(csq) + ")");
  } else if (csq < 15) {
    dbg("📶 SIGNAL: ⚠️ WEAK (" + String(csq) + ")");
  } else if (csq < 21) {
    dbg("📶 SIGNAL: ✅ GOOD (" + String(csq) + ")");
  } else {
    dbg("📶 SIGNAL: 🔥 EXCELLENT (" + String(csq) + ")");
  }
}

// ================= SETUP =================
void setup() {

  Serial.begin(115200);
  delay(2000);

  dbg("===============================");
  dbg("🚀 ESP32 FINAL FAST BOOT");
  dbg("===============================");

  gsm.begin(115200, SERIAL_8N1, GSM_RX, GSM_TX);

  pinMode(RELAY1, OUTPUT);
  pinMode(RELAY2, OUTPUT);
  pinMode(RELAY3, OUTPUT);
  pinMode(RELAY4, OUTPUT);

  // SAFE BOOT
  digitalWrite(RELAY1, LOW);
  digitalWrite(RELAY2, LOW);
  digitalWrite(RELAY3, LOW);
  digitalWrite(RELAY4, LOW);

  if (!initLTE()) {
    dbg("⛔ LTE FAIL → RESTART");
    delay(5000);
    ESP.restart();
  }

  initHTTP();

  lastPoll   = millis() - POLL_INTERVAL;
  lastSignal = millis() - SIGNAL_INTERVAL;
}

// ================= LOOP =================
void loop() {

  unsigned long now = millis();

  // 🔥 FAST HTTP POLL
  if (now - lastPoll >= POLL_INTERVAL) {
    lastPoll = now;

    String json = httpGET();
    if (json.length()) {
      applyRelays(json);
    } else {
      dbg("⚠️ HTTP FAIL → RESET HTTP");
      initHTTP();
    }
  }

  // 📶 LOW-FREQ SIGNAL CHECK (NO DELAY)
  if (now - lastSignal >= SIGNAL_INTERVAL) {
    lastSignal = now;
    checkSignal();
  }
}