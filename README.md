# 4G LTE Home Automation Using ESP32 & A7670C (HTTP Dashboard)

A complete **4G LTE based Home Automation project** to control relays from a live dashboard **without WiFi**.

This project is built for remote and rural areas where broadband/WiFi is unavailable. ESP32 uses the **A7670C LTE module** over UART, sends HTTP requests to a server, fetches relay states, and switches loads in near real time.

## Video Demo (Yarana IoT Guru)
- Title: **4G LTE Home Automation Using ESP32 & A7670C | Control Relays Without WiFi | HTTP Requests Dashboard**
- YouTube: https://youtu.be/dWeRbg-z_mY

## Why This Project
- Works where WiFi is not available
- Uses mobile network (4G LTE) for internet
- Simple HTTP architecture (easy to host on shared hosting/VPS)
- Real-time style relay switching from web dashboard

## Key Features
- 4G LTE Home Automation (No WiFi required)
- ESP32 + A7670C LTE integration
- HTTP request/response based control
- Live web dashboard for 4 relays
- Fast polling logic in firmware
- Suitable for remote farms, industrial sites, factories

## Applications
- Smart home automation
- Industrial automation
- Remote device control
- Agriculture and farm motor/pump control
- Construction and rural site automation

## Project Structure
- `home_automation_4g_http.ino` : ESP32 firmware (A7670C AT commands + HTTP polling + relay control)
- `relay_dashboard.php` : Web UI for relay ON/OFF control
- `relay_state.php` : Lightweight JSON endpoint for current relay states
- `relay_update.php` : API endpoint to update relay states (POST)
- `relay_state.json` : Stored relay status data

## Hardware Required
- ESP32 Dev Board
- A7670C 4G LTE module
- Active SIM card with data plan
- 4-Channel Relay Module
- 5V suitable power supply (relay + module as required)
- Jumper wires

## Pin Configuration (from firmware)
- GSM RX (ESP32 GPIO5)
- GSM TX (ESP32 GPIO4)
- Relay 1: GPIO23
- Relay 2: GPIO22
- Relay 3: GPIO21
- Relay 4: GPIO19

> Note: Relay modules can be active LOW or active HIGH. Verify your module logic before mains load connection.

## Network & Server Configuration
Firmware currently uses:
- APN: `airtelgprs.com`
- URL: `http://spinsx.online/smart/relay_state.php`

If you host on a different domain/path, update in `home_automation_4g_http.ino`:
- `const char* APN = "your_apn";`
- `const char* URL = "http://your-domain/path/relay_state.php";`

## How System Works
1. Dashboard sends relay status update to `relay_update.php`.
2. Server stores latest state in `relay_state.json`.
3. ESP32 polls `relay_state.php` over 4G LTE (HTTP GET).
4. ESP32 parses JSON response.
5. Relay pins are updated instantly.
6. Dashboard auto-sync keeps UI updated.

## API Endpoints

### 1) Get Relay State
- Endpoint: `relay_state.php`
- Method: `GET`
- Response example:

```json
{"r1":1,"r2":0,"r3":1,"r4":0}
```

### 2) Update Relay State
- Endpoint: `relay_update.php`
- Method: `POST`
- Form fields or JSON body: `r1`, `r2`, `r3`, `r4`
- Response example:

```json
{
  "status": "success",
  "state": {"r1":1,"r2":0,"r3":1,"r4":0}
}
```

## Setup Guide

### A) ESP32 Firmware Setup
1. Open `home_automation_4g_http.ino` in Arduino IDE.
2. Install ESP32 board package.
3. Install ArduinoJson library.
4. Update APN/URL if required.
5. Select ESP32 board and COM port.
6. Upload firmware.
7. Open Serial Monitor at `115200` baud.

### B) Server Setup (PHP Hosting)
1. Upload these files to your server directory:
   - `relay_dashboard.php`
   - `relay_state.php`
   - `relay_update.php`
   - `relay_state.json`
2. Ensure file write permission for `relay_state.json`.
3. Open `relay_dashboard.php` in browser.
4. Toggle buttons and verify JSON updates.

## Important Safety Notes
- Do not directly handle high-voltage mains without proper isolation.
- Use relay board with opto-isolation and correct PSU sizing.
- Test first with low-voltage loads.

## Troubleshooting
- No LTE IP: check SIM activation, APN, antenna, signal quality.
- Relay not changing: verify active LOW/HIGH logic and GPIO wiring.
- Dashboard not updating: check PHP errors and write permissions.
- HTTP fail in serial log: verify endpoint URL and server accessibility.

## Channel & Support
- YouTube Channel: **Yarana IoT Guru**
- Subscribe for more IoT, ESP32, GSM/LTE, and automation projects.

## Project & Technical Support
- Contact: **+91-7052722734**

## License
You can keep this project open for learning/demo use. Add your preferred license file (`MIT`, `Apache-2.0`, etc.) if needed.
