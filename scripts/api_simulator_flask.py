"""
Marka Logistik - Driver Mobile API, Geofence & e-POD Test Simulator (Flask)
Jalankan: python scripts/api_simulator_flask.py
Buka di browser: http://127.0.0.1:5050
"""

from flask import Flask, request, jsonify, render_template_string
import requests

app = Flask(__name__)

HTML_TEMPLATE = """
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Marka Logistik - API & Geofence Simulator</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen p-4 md:p-8">
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-[#163D64]">Marka Logistik — Driver API, Geofence & e-POD Simulator</h1>
                <p class="text-xs text-slate-500 mt-1">Alat bantu uji Skenario 4 tanpa Postman. Pastikan server Laravel berjalan di Base URL di bawah.</p>
            </div>
            <div class="flex items-center gap-2">
                <label class="text-xs font-semibold text-slate-600">Laravel URL:</label>
                <input id="baseUrl" type="text" value="http://127.0.0.1:8000" class="px-3 py-1.5 text-xs border border-slate-300 rounded-lg w-52" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 space-y-5">
                <!-- 1. Login Driver -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-[#163D64]">1. Login Driver (POST /api/authentication/login)</h2>
                        <span id="tokenBadge" class="text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-500">Belum Login</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input id="email" type="text" value="driver@gmail.com" placeholder="Email / Username Driver" class="px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                        <input id="password" type="password" value="password" placeholder="Password" class="px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                    </div>
                    <div class="flex items-center gap-2">
                        <button onclick="loginDriver()" class="px-4 py-2 text-xs font-semibold text-white bg-[#0876CD] hover:bg-[#163D64] rounded-lg">Login & Ambil JWT</button>
                        <button onclick="fetchDeliveries()" class="px-4 py-2 text-xs font-semibold text-[#163D64] bg-slate-100 hover:bg-slate-200 rounded-lg">Ambil Daftar Pengiriman</button>
                    </div>
                    <textarea id="jwtToken" rows="2" placeholder="JWT Token akan muncul otomatis di sini..." class="w-full px-3 py-2 text-[11px] font-mono bg-slate-50 border border-slate-200 rounded-lg"></textarea>
                </div>

                <!-- 2. Target Pengiriman & Pool -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-3">
                    <h2 class="text-sm font-bold text-[#163D64]">2. Target Pengiriman, GPS Ping & Geofence</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Delivery ID</label>
                            <input id="deliveryId" type="number" value="6" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Delivery Pool ID</label>
                            <input id="poolId" type="number" value="1" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                        </div>
                        <div class="flex items-end">
                            <button onclick="fetchPools()" class="w-full px-3 py-2 text-xs font-semibold text-[#0876CD] bg-[#E7F2FF] hover:bg-blue-100 rounded-lg">Lihat Pools Delivery</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Latitude</label>
                            <input id="lat" type="text" value="-6.9667" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Longitude</label>
                            <input id="lng" type="text" value="110.4167" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Speed (km/h)</label>
                            <input id="speed" type="number" value="62" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Heading (°)</label>
                            <input id="heading" type="number" value="90" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <button onclick="sendLocationPing()" class="px-3 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg">Kirim GPS Ping</button>
                        <button onclick="checkInPool()" class="px-3 py-2 text-xs font-semibold text-white bg-[#0876CD] hover:bg-[#163D64] rounded-lg">Check-In Pool (Driver)</button>
                        <button onclick="tile38Webhook('enter')" class="px-3 py-2 text-xs font-semibold text-amber-800 bg-amber-100 hover:bg-amber-200 rounded-lg">Tile38 Webhook (ENTER)</button>
                        <button onclick="tile38Webhook('exit')" class="px-3 py-2 text-xs font-semibold text-slate-700 bg-slate-200 hover:bg-slate-300 rounded-lg">Tile38 Webhook (EXIT)</button>
                    </div>
                </div>

                <!-- 3. Simulasi e-POD & SOS -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-3">
                    <h2 class="text-sm font-bold text-[#163D64]">3. Simulasi e-POD (Sebagian / Gagal) & SOS</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Loading Detail ID</label>
                            <input id="loadingDetailId" type="number" value="1" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Delivery Outcome</label>
                            <select id="outcome" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                                <option value="delivered_partial">delivered_partial</option>
                                <option value="failed_attempt">failed_attempt</option>
                                <option value="rejected">rejected</option>
                                <option value="delivered_full">delivered_full</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Failure Reason Code</label>
                            <input id="reasonCode" type="text" value="STORE_CLOSED" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input id="recipientName" type="text" value="Penerima Gudang" placeholder="Nama Penerima" class="px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                        <input id="exceptionNote" type="text" value="Gudang tujuan tutup saat armada tiba" placeholder="Catatan Kejadian / SOS" class="px-3 py-2 text-xs border border-slate-300 rounded-lg" />
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button onclick="sendUnloadingPod()" class="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg">Kirim e-POD</button>
                        <button onclick="sendSos()" class="px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg">Simulasi SOS Darurat</button>
                    </div>
                </div>
            </div>

            <!-- Output Console -->
            <div class="lg:col-span-5">
                <div class="bg-slate-900 text-slate-100 rounded-xl shadow-sm p-5 h-full flex flex-col">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-sm font-bold text-emerald-400">Response API Laravel</h2>
                        <span id="statusBadge" class="text-xs font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-300">Menunggu aksi...</span>
                    </div>
                    <pre id="output" class="text-xs font-mono whitespace-pre-wrap break-all overflow-y-auto flex-1 max-h-[540px] text-slate-200">{}</pre>
                </div>
            </div>
        </div>
    </div>

    <script>
        async function callProxy(method, path, payload = null) {
            const baseUrl = document.getElementById("baseUrl").value.trim();
            const token = document.getElementById("jwtToken").value.trim();
            document.getElementById("statusBadge").textContent = "Loading...";
            const res = await fetch("/proxy", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ base_url: baseUrl, method, path, token, payload }),
            });
            const data = await res.json();
            document.getElementById("statusBadge").textContent = `HTTP ${data.status}`;
            document.getElementById("output").textContent = JSON.stringify(data.body, null, 2);
            return data;
        }

        async function loginDriver() {
            const res = await callProxy("POST", "/api/authentication/login", {
                email: document.getElementById("email").value,
                password: document.getElementById("password").value,
            });
            const token = res?.body?.data?.token || res?.body?.access_token || res?.body?.token || "";
            if (token) {
                document.getElementById("jwtToken").value = token;
                const badge = document.getElementById("tokenBadge");
                badge.textContent = "Token Aktif";
                badge.className = "text-[11px] px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-semibold";
            }
        }

        async function fetchDeliveries() {
            await callProxy("GET", "/api/deliveries/get-data");
        }

        async function fetchPools() {
            const id = document.getElementById("deliveryId").value;
            await callProxy("GET", `/api/deliveries/get-pools/${id}`);
        }

        async function sendLocationPing() {
            const id = document.getElementById("deliveryId").value;
            await callProxy("POST", `/api/deliveries/${id}/location-ping`, {
                latitude: parseFloat(document.getElementById("lat").value),
                longitude: parseFloat(document.getElementById("lng").value),
                speed_kmh: parseFloat(document.getElementById("speed").value),
                heading: parseFloat(document.getElementById("heading").value),
            });
        }

        async function checkInPool() {
            const id = document.getElementById("deliveryId").value;
            const poolId = document.getElementById("poolId").value;
            await callProxy("POST", `/api/deliveries/${id}/pools/${poolId}/check-in`, {
                latitude: parseFloat(document.getElementById("lat").value),
                longitude: parseFloat(document.getElementById("lng").value),
            });
        }

        async function tile38Webhook(detect) {
            const poolId = parseInt(document.getElementById("poolId").value, 10);
            await callProxy("POST", "/api/geofence/tile38-webhook", {
                detect,
                delivery_pool_id: poolId,
                latitude: parseFloat(document.getElementById("lat").value),
                longitude: parseFloat(document.getElementById("lng").value),
            });
        }

        async function sendUnloadingPod() {
            const id = document.getElementById("deliveryId").value;
            const ldId = document.getElementById("loadingDetailId").value;
            await callProxy("POST", `/api/deliveries/${id}/unloading-pod/${ldId}`, {
                delivery_outcome: document.getElementById("outcome").value,
                failure_reason_code: document.getElementById("reasonCode").value,
                recipient_name: document.getElementById("recipientName").value,
                exception_note: document.getElementById("exceptionNote").value,
            });
        }

        async function sendSos() {
            await callProxy("POST", "/api/sos", {
                delivery_id: parseInt(document.getElementById("deliveryId").value, 10),
                latitude: document.getElementById("lat").value,
                longitude: document.getElementById("lng").value,
                description: document.getElementById("exceptionNote").value,
            });
        }
    </script>
</body>
</html>
"""


@app.route("/")
def index():
    return render_template_string(HTML_TEMPLATE)


@app.route("/proxy", methods=["POST"])
def proxy():
    data = request.get_json(force=True)
    base_url = data.get("base_url", "http://127.0.0.1:8000").rstrip("/")
    method = data.get("method", "GET").upper()
    path = "/" + data.get("path", "").lstrip("/")
    token = data.get("token", "").strip()
    payload = data.get("payload")

    headers = {"Accept": "application/json"}
    if token:
        headers["Authorization"] = f"Bearer {token}"

    try:
        resp = requests.request(
            method=method,
            url=f"{base_url}{path}",
            headers=headers,
            json=payload if method != "GET" else None,
            timeout=15,
        )
        try:
            body = resp.json()
        except ValueError:
            body = {"raw": resp.text}
        return jsonify({"status": resp.status_code, "body": body})
    except requests.RequestException as exc:
        return jsonify({"status": 502, "body": {"error": str(exc)}})


if __name__ == "__main__":
    print("Marka Logistik Simulator berjalan di http://127.0.0.1:5050")
    app.run(host="127.0.0.1", port=5050, debug=True)

