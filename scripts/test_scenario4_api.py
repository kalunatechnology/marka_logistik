"""
Eksekutor Uji Langsung Skenario 4 (Driver Mobile API, Geofence, Tile38 Webhook, e-POD & SOS)
Jalankan langsung:
    python scripts/test_scenario4_api.py
Opsi tambahan:
    python scripts/test_scenario4_api.py --base-url http://127.0.0.1:8000 --email driver@gmail.com --password password --delivery-id 6 --pool-id 1 --loading-detail-id 1
"""

import argparse
import json
import sys
import requests


def log_step(step_no: int, title: str, resp: requests.Response):
    ok = 200 <= resp.status_code < 300
    status_label = "PASS" if ok else "FAIL"
    print(f"\n[{status_label}] Langkah {step_no}: {title} (HTTP {resp.status_code})")
    try:
        print(json.dumps(resp.json(), indent=2, ensure_ascii=False))
    except ValueError:
        print(resp.text[:500])
    return ok


def main():
    parser = argparse.ArgumentParser(description="Uji HTTP end-to-end Skenario 4 Marka Logistik")
    parser.add_argument("--base-url", default="http://127.0.0.1:8000")
    parser.add_argument("--email", default="driver@gmail.com")
    parser.add_argument("--password", default="password")
    parser.add_argument("--delivery-id", type=int, default=None)
    parser.add_argument("--pool-id", type=int, default=None)
    parser.add_argument("--loading-detail-id", type=int, default=None)
    parser.add_argument("--outcome", default="delivered_partial", choices=["delivered_partial", "failed_attempt", "rejected", "delivered_full"])
    parser.add_argument("--reason-code", default="STORE_CLOSED")
    parser.add_argument("--skip-sos", action="store_true")
    args = parser.parse_args()

    base = args.base_url.rstrip("/")
    headers = {"Accept": "application/json", "Content-Type": "application/json"}

    # 1. Login Driver -> JWT Token
    r_login = requests.post(
        f"{base}/api/authentication/login",
        headers=headers,
        json={"email": args.email, "password": args.password},
        timeout=15,
    )
    if not log_step(1, "POST /api/authentication/login", r_login):
        print("\nGagal login driver. Pastikan server Laravel menyala & kredensial benar.")
        sys.exit(1)

    login_json = r_login.json()
    token = (
        login_json.get("data", {}).get("token")
        or login_json.get("access_token")
        or login_json.get("token")
    )
    if not token:
        print("\nJWT token tidak ditemukan di response login.")
        sys.exit(1)
    headers["Authorization"] = f"Bearer {token}"

    # 2. Ambil daftar pengiriman aktif (status=on_the_way) jika --delivery-id belum diisi
    delivery_id = args.delivery_id
    loading_detail_id = args.loading_detail_id
    r_list = requests.get(f"{base}/api/deliveries/get-data?status=on_the_way", headers=headers, timeout=15)
    log_step(2, "GET /api/deliveries/get-data?status=on_the_way", r_list)
    if r_list.ok:
        items = r_list.json().get("data", [])
        if isinstance(items, dict):
            items = items.get("data", [])
        if items:
            chosen = next((i for i in items if i.get("id") == delivery_id), items[0]) if delivery_id else items[0]
            if delivery_id is None:
                delivery_id = chosen.get("id")
            if loading_detail_id is None and chosen.get("loading_details"):
                loading_detail_id = chosen["loading_details"][0].get("id")
    if not delivery_id:
        print("\nTidak ada delivery_id aktif ditemukan. Berikan --delivery-id secara manual.")
        sys.exit(1)
    print(f"--> Menggunakan delivery_id = {delivery_id}")

    # 3. Ambil pool pengiriman jika --pool-id belum diisi
    pool_id = args.pool_id
    lat, lng = -6.137501, 106.883607
    r_pools = requests.get(f"{base}/api/deliveries/get-pools/{delivery_id}", headers=headers, timeout=15)
    log_step(3, f"GET /api/deliveries/get-pools/{delivery_id}", r_pools)
    if r_pools.ok:
        pools_data = r_pools.json().get("data", [])
        if isinstance(pools_data, dict):
            pools = pools_data.get("pools") or pools_data.get("data") or []
        else:
            pools = pools_data
        if pools:
            target = next((p for p in pools if not p.get("status_pool")), pools[0])
            if pool_id is None:
                pool_id = target.get("id")
            lp = target.get("location_pool") or {}
            if lp.get("latitude") and lp.get("longitude"):
                lat = float(lp["latitude"])
                lng = float(lp["longitude"])
    if not pool_id:
        pool_id = 1
    print(f"--> Menggunakan pool_id = {pool_id} ({lat}, {lng})")

    # 4. Kirim GPS Location Ping
    r_ping = requests.post(
        f"{base}/api/deliveries/{delivery_id}/location-ping",
        headers=headers,
        json={"latitude": lat, "longitude": lng, "speed_kmh": 62, "heading": 90},
        timeout=15,
    )
    log_step(4, f"POST /api/deliveries/{delivery_id}/location-ping", r_ping)

    # 5. Simulasi Check-In Pool Driver
    r_checkin = requests.post(
        f"{base}/api/deliveries/{delivery_id}/pools/{pool_id}/check-in",
        headers=headers,
        json={"latitude": lat, "longitude": lng},
        timeout=15,
    )
    log_step(5, f"POST /api/deliveries/{delivery_id}/pools/{pool_id}/check-in", r_checkin)

    # 6. Simulasi Tile38 Geofence Webhook
    r_tile38 = requests.post(
        f"{base}/api/geofence/tile38-webhook",
        headers={"Accept": "application/json", "Content-Type": "application/json"},
        json={"detect": "enter", "delivery_pool_id": pool_id, "latitude": lat, "longitude": lng},
        timeout=15,
    )
    log_step(6, "POST /api/geofence/tile38-webhook", r_tile38)

    # 7. Simulasi e-POD Gagal / Diterima Sebagian (jika loading_detail_id tersedia)
    if loading_detail_id:
        r_pod = requests.post(
            f"{base}/api/deliveries/{delivery_id}/unloading-pod/{loading_detail_id}",
            headers=headers,
            json={
                "delivery_outcome": args.outcome,
                "failure_reason_code": args.reason_code,
                "recipient_name": "Penerima Gudang",
                "exception_note": f"Simulasi {args.outcome} ({args.reason_code})",
            },
            timeout=15,
        )
        log_step(7, f"POST /api/deliveries/{delivery_id}/unloading-pod/{loading_detail_id}", r_pod)
    else:
        print("\n[SKIP] Langkah 7 (e-POD): lewati karena --loading-detail-id belum diberikan (contoh: --loading-detail-id 1)")

    # 8. Simulasi SOS
    if not args.skip_sos:
        r_sos = requests.post(
            f"{base}/api/sos",
            headers=headers,
            json={
                "delivery_id": delivery_id,
                "latitude": str(lat),
                "longitude": str(lng),
                "description": "Simulasi SOS Darurat dari script uji Python",
            },
            timeout=15,
        )
        log_step(8, "POST /api/sos", r_sos)

    print("\nSelesai! Silakan buka Detail Pengiriman, /admin/incidents, dan Audit Trails di Web Admin untuk verifikasi.")


if __name__ == "__main__":
    main()

