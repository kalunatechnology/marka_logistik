# Skenario Pengujian End-to-End (Real-World Operational Flow) — Marka Logistik TMS

Panduan ini disusun mengikuti **alur kerja nyata operasional logistik dari hulu ke hilir**, bukan sekadar daftar URL atau tombol. Setiap skenario menguji keterkaitan antarmodul secara berurutan sebagaimana digunakan oleh **Admin Operasional, Dispatcher, Koordinator Lapangan, dan Driver** di dunia nyata.

> **Akses Login Awal**: `http://127.0.0.1:8000/admin/login`
> - **Email**: `superadmin@marka.com` (atau `internal@gmail.com`)
> - **Password**: `password`

---

## Skenario 1: Persiapan Operasional Harian (Setup Armada, Kru, Lokasi & Readiness)

**Cerita Kasus Nyata:**
Pagi hari sebelum penjadwalan pengiriman dimulai, Admin Operasional menyiapkan data armada, driver, jenis muatan baru, titik gudang tujuan baru, serta mencatat kondisi kesiapan armada dan kru hari ini (ada 1 truk yang masuk bengkel dan 1 driver yang izin sakit).

### Alur Pengujian:
1. **Daftarkan Kendaraan & Muatan Master**
   - Masuk ke **Mobil → Data Mobil**, tambahkan tipe mobil baru (misal *Marka EV Van*). Pastikan kode `CAR-XXXX` terbentuk otomatis.
   - Masuk ke **Armada → Data Armada**, pastikan unit armada aktif tersedia.
   - Masuk ke **Driver**, pastikan daftar driver aktif tersedia. Coba nonaktifkan/hapus 1 driver uji coba yang belum pernah dipakai, lalu pastikan histori pengiriman driver lama **tidak ikut terhapus**.
2. **Daftarkan Lokasi Gudang / Customer Baru**
   - Masuk ke **Data Lokasi Pool**, tambahkan 1 lokasi baru (misal *Gudang Hub Cikarang*, `pool_type: loading` atau `unloading`, isi koordinat `latitude` & `longitude`).
3. **Catat Kesiapan Harian (CC & MP Readiness)**
   - Masuk ke **Readiness → CC Readiness**, catat 1 armada berstatus `RPR` (*Repair Schedule*) untuk tanggal besok.
   - Masuk ke **Readiness → MP Readiness**, catat 1 driver berstatus `SKT` (*Sakit*) untuk tanggal besok.
4. **Hasil yang Diharapkan:**
   - Halaman Readiness memuat matriks harian tanpa error SQL.
   - Ketika nanti Dispatcher membuat penugasan untuk tanggal besok, armada `RPR` dan driver `SKT` tersebut **otomatis tidak muncul** di pilihan penugasan.

---

## Skenario 2: Siklus Penuh Pengiriman Car Carrier (Jakarta → Semarang → Kembali ke Garasi)

**Cerita Kasus Nyata:**
Dispatcher menjadwalkan pengiriman 2 unit mobil baru menggunakan truk Car Carrier dengan rute reguler pulang-pergi (*round-trip*) bersama Driver utama dan Asisten Driver. Perjalanan dipantau mulai dari garasi keberangkatan hingga kembali ke pool.

### Alur Pengujian:
1. **Penugasan Pengiriman (`Assigned`)**
   - Buka **Pengiriman → Penugasan → Tambah Penugasan**.
   - Pilih **Profil Operasional Industri**: `Car Carrier / Finished Vehicle Logistics` (`CAR_CARRIER`).
   - Pilih **Tipe Perjalanan**: `Pulang-Pergi (Round Trip)`.
   - Pilih Armada, Driver, Asisten Driver, Tujuan Loading, Tujuan Unloading, dan Template Rute → **Simpan**.
2. **Pemeriksaan Pra-Keberangkatan (`Pre-Trip Check`)**
   - Masuk ke **Detail Pengiriman** yang baru dibuat.
   - Buka tab **Cek Driver & Asisten**, lakukan pengecekan kesehatan & APD Driver + Asisten, lalu klik **Berangkatkan (On The Way)**.
   - Status pengiriman berubah menjadi **`on_the_way`** dan otomatis berpindah ke daftar **Pengiriman → Dalam Perjalanan**.
3. **Pemantauan Peta & Timeline (`Live Tracking`)**
   - Di halaman **Detail Pengiriman**, perhatikan **Peta Rute & Live Transit Control** (`Marka GeoControl`) dan **Unified Tracking Timeline** di sebelahnya:
     - Timeline sudah mencatat `TRIP_ASSIGNED` dan `TRIP_DEPARTED`.
     - Uji switcher peta (**Vector / Dark / Satelit**), klik pill titik rute untuk memfokuskan kamera, lalu tekan **Simulasi Transisi Rute (60 FPS)** & **Kamera: Follow 3D** untuk melihat animasi truk bergerak mengikuti jalur.
4. **Proses Muat, Cek 5 Sisi & Terbit SJKB (`Loading`)**
   - Buka tab **List Unit**, tambahkan unit mobil beserta nomor rangka.
   - Buka tab **Loading & Surat Jalan**, buat SJKB, isi jam masuk/keluar muat, dan lengkapi pengecekan 5 sisi bodi mobil + 6 kelengkapan aksesoris.
   - Verifikasi data SJKB tersebut langsung muncul di menu **Pengiriman → SJKB & Loading** dengan badge status berwarna biru (`on_the_way`).
5. **Monitoring di Jalan & Inspeksi (`On-Road & WAC`)**
   - Buka tab **OnRoad Monitoring**, catat laporan posisi/cek poin driver di jalan.
   - Buka menu **Data → Data APD & Kesehatan**, **Data WAC**, dan **Data SOP** di sidebar utama untuk memastikan seluruh hasil inspeksi terekam di laporan pusat.
6. **Pembongkaran & Penyelesaian Perjalanan (`Unloading → Completed`)**
   - Buka tab **Unloading & e-POD**, selesaikan pembongkaran untuk SJKB tersebut.
   - Setelah titik rute terakhir (`pulang`) selesai dicek, banner **Selesaikan Perjalanan** akan muncul di bagian atas Detail Pengiriman. Klik **Selesaikan Perjalanan**.
   - Pengiriman berpindah ke **Pengiriman → Selesai**, status armada & driver kembali `available`, dan Timeline mencatat `TRIP_COMPLETED`.

---

## Skenario 3: Pengiriman Trucking Non-Car-Carrier (One-Way & Rute Kustom Langsung dari Peta)

**Cerita Kasus Nyata:**
Klien menyewa truk *FTL Charter* sekali jalan (*One-Way*) untuk mengirim barang ke beberapa titik tujuan tanpa Asisten Driver, dan armada tidak wajib kembali ke garasi asal setelah bongkar selesai. Rute disusun langsung oleh Dispatcher dengan mengeklik titik di peta.

### Alur Pengujian:
1. **Buat Penugasan One-Way via Peta**
   - Buka **Pengiriman → Penugasan → Tambah Penugasan**.
   - Pilih **Profil Operasional Industri**: `Trucking Companies (FTL Charter)` (`FTL_TRUCKING`).
   - Pilih **Tipe Perjalanan**: `Sekali Jalan (One-Way)`.
   - Kosongkan **Asisten Driver** (tidak wajib untuk profil ini).
   - Aktifkan switch **Custom Rute**.
   - Pada peta **Marka GeoControl** yang muncul:
     - Cari kota tujuan lewat kotak **Cari kota / lokasi** (misal `Semarang`, lalu `Surabaya`).
     - **Klik langsung di peta** untuk menambahkan titik-titik rute, dan geser marker bila perlu menyesuaikan posisi.
     - Klik **Optimalkan Urutan (VROOM)** untuk mengurutkan titik secara otomatis.
   - Simpan penugasan.
2. **Verifikasi Perbedaan Alur Kerja (Tanpa Terkunci Car Carrier)**
   - Buka **Detail Pengiriman** tersebut dan perhatikan sidebar detailnya:
     - Label **List Unit** otomatis menyesuaikan menjadi **Daftar Muatan (Kargo)**.
     - Tab khusus Car Carrier seperti **Cek SOP (Load/Unload)** dan **Cek Armada (Return)** otomatis tidak ditampilkan.
   - Setelah diberangkatkan dan seluruh titik `unloading` selesai, banner **Selesaikan Perjalanan** langsung muncul tanpa harus melewati pool `pulang`.

---

## Skenario 4: Simulasi Lapangan Mobile Driver, Geofence Otomatis & Kondisi Abnormal

**Cerita Kasus Nyata:**
Saat armada sedang dalam perjalanan (misal pengiriman `MRK-OTW-0001` atau `MRK-OTW-0002` yang sudah tersedia), Driver mengirim lokasi GPS berkala, masuk ke radius geofence titik transit, melaporkan kondisi gagal kirim / kendala di jalan, dan seluruh aktivitas diaudit oleh sistem.

### Alur Pengujian:
1. **Simulasi Geofence & GPS Driver (via API / Postman)**
   - Login driver via `POST /api/authentication/login` untuk mendapatkan JWT token.
   - Kirim koordinat GPS berkala via `POST /api/deliveries/{deliveryId}/location-ping`.
   - Simulasikan kedatangan di titik pool via `POST /api/deliveries/{deliveryId}/pools/{poolId}/check-in` (atau simulasi webhook **Tile38** via `POST /api/geofence/tile38-webhook` dengan `{ "detect": "enter", "delivery_pool_id": <id> }`).
   - Buka ulang **Detail Pengiriman** di Web Admin dan cek **Unified Tracking Timeline**: event `STOP_ARRIVED` / `GEOFENCE_ENTERED` otomatis tercatat dan warna segmen rute di peta berubah menjadi hijau pada segmen yang sudah dilewati.
2. **Simulasi e-POD Gagal / Diterima Sebagian**
   - Kirim `POST /api/deliveries/{deliveryId}/unloading-pod/{loadingDetailId}` dengan `delivery_outcome: "delivered_partial"` atau `"failed_attempt"` beserta `failure_reason_code` (misal `STORE_CLOSED`).
   - Pastikan status pengiriman barang (`shipment_status`) berubah menjadi `partially_delivered` / `failed`, dan tercatat di Timeline sebagai `DELIVERY_FAILED`.
3. **Pengecekan Laporan Abnormal & Audit Trail**
   - Buka **Informasi Abnormal Perjalanan** (`/admin/incidents`) untuk melihat laporan insiden/SOS.
   - Buka **Data → Data WAC Gagal** untuk memeriksa armada yang memiliki temuan gagal inspeksi.
   - Buka **Audit Trails → Admin Logs** dan **Api Logs** untuk memastikan seluruh aksi perubahan data oleh Admin dan Driver terekam lengkap.

---

## Skenario 5: Arsitektur Tata Kelola User 2-Tier (`Beyond Company` vs `In Company`) & Multi-Company Governance

**Cerita Kasus Nyata:**
Platform Marka Logistik memisahkan tata kelola user ke dalam **2 klasifikasi utama** agar batas otoritas lintas perusahaan dan internal perusahaan benar-benar bersih (tanpa sistem toggle modul manual maupun tab Departemen & Divisi yang membingungkan):
1. **User `Beyond Company` (`super admin`):** Berada di luar ikatan satu perusahaan (`company_id = null`), mengelola entitas perusahaan, klasifikasi aplikasi (*blueprint*), serta akun `Beyond Company` lainnya.
2. **User `In Company`:** Terikat ke satu perusahaan (`company_id`) tertentu. Otoritas tertinggi di dalam perusahaan tersebut adalah **`Company Admin`** (`company admin` / badge `Admin PT`), sedangkan role operasionalnya otomatis disesuaikan dengan **Klasifikasi Aplikasi (`CompanyAppBlueprint`)** perusahaan tempat user berada.

### Daftar Akun Uji Multi-Company & Klasifikasi Aplikasi (`app_blueprint_code`):
| Klasifikasi User / Role | Nama Pengguna | Email Login | Password | Perusahaan & Klasifikasi Aplikasi |
| :--- | :--- | :--- | :--- | :--- |
| **`Beyond Company` — Super Admin** | Super Admin / Super Admin Marka | `internal@gmail.com` / `superadmin@marka.com` | `password` | Global (`company_id: null`, Cross-Tenant) |
| **`In Company` — Company Admin (`APP_CAR_CARRIER`)** | Admin PT Marka Logistik | `admin.marka@marka.id` | `password` | **PT Marka Logistik Indonesia** (`MRK` — Car Carrier 🔒) |
| **`In Company` — Company Admin (`APP_WAREHOUSE_DIST`)** | Laode Fahmi Hidayat | `admin.sinergi@marka.id` | `password` | **PT Sinergi Muda Arsa** (`SMA` — Warehouse & Retail Dist 🔒) |
| **`In Company` — Company Admin (`APP_COLD_CHAIN_FOOD`)** | Siti Rahma | `admin.food@marka.id` | `password` | **PT Segar Pangan Nusantara** (`FOOD` — Cold Chain & Food 🔒) |
| **`In Company` — Company Admin (`APP_CORPORATE_ASSET`)** | Dimas Pratama | `admin.corp@marka.id` | `password` | **PT Arsalynk Aset Korporat** (`CORP` — Corporate Asset Non-Armada 🔒) |
| **`In Company` — Operasional (`admin planner`)** | Arof Fudding | `arof@arsalynk.com` | `password` | **PT Sinergi Muda Arsa** (`SMA`) |
| **`In Company` — Driver (`driver`)** | Budi Santoso (Driver SMA) | `driver.sinergi@marka.id` | `password` | **PT Sinergi Muda Arsa** (`SMA` — `Armada B 9821 SMA`) |

### Perbandingan Isolasi Data Antar Perusahaan (Tenant Boundary):
| Modul / Halaman | PT Marka Logistik Indonesia (`MRK`) | PT Sinergi Muda Arsa (`SMA`) |
| :--- | :--- | :--- |
| **Profil Operasi Default** | `CAR_CARRIER` | `FTL_TRUCKING` |
| **Pengiriman (`/admin/deliveries/on-the-way`)** | 7 Pengiriman (`MRK-OTW-0001`, dll.) | 1 Pengiriman (`SMA-FTL-202611-001`) |
| **Armada (`/admin/trailers/trailer`)** | 31 Armada Car Carrier | 1 Armada (`B 9821 SMA` — Wingbox 01) |
| **Driver (`/admin/driver`)** | 21 Driver Marka | 1 Driver (`Budi Santoso (Driver SMA)`) |
| **User Management (`/admin/users`)** | User Terisolasi ke `MRK` | User Terisolasi ke `SMA` |
| **Pelanggan & Muatan (`/admin/data/pelanggan`)** | Pelanggan & Muatan Marka | `PT Nusantara Retail Distribusi` & `Palet FMCG` |
| **Insiden (`/admin/incidents`)** | Laporan Insiden Marka | Laporan Insiden (`Antrean Bongkar Muat Gudang FMCG`) |

### Alur Pengujian:
1. **Pengujian `Beyond Company` — Super Admin (`internal@gmail.com` atau `superadmin@marka.com`)**
   - Klik tombol popover **`Company: ... [Admin Pick]`** di Topbar atas:
     - Pilih **`Semua Perusahaan (Global)`** untuk melihat seluruh user `In Company` lintas PT, atau pilih PT tertentu (misal **`PT Sinergi Muda Arsa (SMA)`**) untuk mengisolasi seluruh modul ke PT tersebut.
   - Buka menu **Pengguna & Pengaturan → Pengguna & Akses** (`/admin/companies`), yang memiliki **4 Tab Governance** khusus Super Admin:
     1. **`Team Access Control`**:
        - Saat Topbar di mode `Global`, daftar kiri menampilkan seluruh user `In Company` lengkap dengan **badge nama & kode PT** masing-masing (misal `PT Marka Logistik Indonesia (MRK)`, `PT Arsalynk Aset Korporat (CORP)`).
        - Gunakan **dropdown Filter Perusahaan** dan tombol filter **`Admin PT`** di panel kiri untuk menyaring user per PT.
        - Klik **`Invite user`**: pilih **Perusahaan (Company)** tujuan, pastikan **Klasifikasi Aplikasi** & pilihan **Role Operasional** otomatis menyesuaikan blueprint PT tersebut (PT non-Car Carrier tidak memunculkan role SQ/Area Loading-Unloading), dan uji opsi **`Jadikan sebagai Company Administrator`**.
        - Di panel editor kanan, uji pemindahan **Perusahaan (Company)** user, perubahan **Role Utama**, **Multi-Role Operasional**, dan **`Simpan Perubahan`**.
     2. **`Entitas Perusahaan`**: Tambah perusahaan baru beserta Company Admin awalnya, atau edit klasifikasi PT eksisting.
     3. **`User Beyond Company`**: Kelola akun **Super Admin (`Beyond Company`)** lintas perusahaan (`+ Tambah Super Admin`, `Edit`, `Hapus`). Pastikan akun yang sedang Anda pakai login tidak dapat dihapus sendiri.
     4. **`Klasifikasi Aplikasi`**: Lihat dan terapkan 8 blueprint aplikasi ke perusahaan target.
   - Buka juga **User Managements** (`/admin/users`):
     - Pastikan akun Super Admin tampil dengan badge **`Beyond Company · PLATFORM`**, sedangkan akun perusahaan tampil dengan badge **`In Company · <Kode PT>`**.
     - Klik **`Add Account`** dan uji pemilih **Klasifikasi User (`Scope`)** (`In Company` vs `Beyond Company`).

2. **Pengujian `In Company` — Company Admin (`admin.sinergi@marka.id` / `password`)**
   - Logout, lalu login sebagai **Company Administrator PT Sinergi Muda Arsa** (`admin.sinergi@marka.id` / `password`).
   - Perhatikan perubahan UI:
     - Pill di header atas menampilkan **`Company: PT Sinergi Muda Arsa 🔒`** (terkunci, tidak bisa berpindah ke perusahaan lain).
     - Buka **Pengguna & Akses** (`/admin/companies`): **tidak ada tab yang membingungkan** (tab `Departemen & Divisi`, `Entitas Perusahaan`, `User Beyond Company`, dan `Klasifikasi Aplikasi` tidak ditampilkan) — halaman langsung fokus pada **Team Access Control** milik `SMA` saja.
     - Hanya role operasional yang relevan dengan blueprint `APP_WAREHOUSE_DIST` (`company admin`, `admin planner`, `admin on-road monitoring`, `driver`, `user`) yang tersedia; role `super admin` tidak pernah muncul dan tidak bisa diberikan.

3. **Pengujian `In Company` — User Operasional (`arof@arsalynk.com` / `password`)**
   - Logout, lalu login sebagai **`arof@arsalynk.com`** / `password`.
   - Pastikan akses menu mengikuti **Klasifikasi Aplikasi (`APP_WAREHOUSE_DIST`)** dan role operasionalnya tanpa akses ke manajemen perusahaan maupun akun perusahaan lain.

---

## Skenario 6: Pengujian Arsitektur Multi-Application (Banyak Aplikasi dalam Satu Sistem) & Universal Movement Engine

**Konsep Penting Sebelum Menguji:**
Platform ini **bukan** sekadar satu aplikasi tunggal dengan checkbox modul yang sama untuk semua perusahaan. Setiap `Company` memiliki **Klasifikasi Aplikasi (`app_blueprint_code`)** yang mengubah **Sidebar, Dashboard, Terminologi, Form Input, dan Stage-Gate Workflow** secara otomatis, sambil tetap ditopang oleh satu *Shared Movement Engine* di backend.

> **Persiapan Database (jika baru pull/reset):**
> ```bash
> php artisan migrate --force
> php artisan db:seed --class=CompanyAppBlueprintSeeder --force
> php artisan db:seed --class=MovementProfileSeeder --force
> php artisan db:seed --class=MultiCompanySeeder --force
> ```

### A. Menguji Perbedaan Pengalaman Aplikasi Antar Perusahaan
Cara paling cepat menguji adalah login sebagai **Super Admin**, lalu ganti perusahaan lewat dropdown **`Company: ...`** di Topbar atas (atau login langsung menggunakan akun Company Admin masing-masing):

| Yang Harus Diamati | `PT Marka Logistik` (`APP_CAR_CARRIER`) | `PT Sinergi Muda Arsa` (`APP_WAREHOUSE_DIST`) | `PT Segar Pangan Nusantara` (`APP_COLD_CHAIN_FOOD`) | `PT Arsalynk Aset Korporat` (`APP_CORPORATE_ASSET`) |
| :--- | :--- | :--- | :--- | :--- |
| **Akun Login Langsung** | `admin.marka@marka.id` | `admin.sinergi@marka.id` | `admin.food@marka.id` | `admin.corp@marka.id` |
| **Menu Sidebar Kiri** | Menu lengkap Car Carrier (Armada, Mobil, WAC, SJKB, Readiness) | *Warehouse Control Tower*, *Operasional Mutasi & Toko*, *Armada Wingbox* | *Cold Chain Control Tower*, *Distribusi & Batch Pangan*, *Armada Reefer* | *Asset Control Tower*, *Mutasi Aset & BAST* (**Tidak ada menu Truk/Trailer/Driver sama sekali**) |
| **Tampilan `/admin/dashboard`** | Dashboard Car Carrier (Grafik Tujuan, WAC Gagal, SIM/KIR Expired) | **WarehouseDistDashboard** (*Mutasi Stok In-Transit*, *Selisih Rekonsiliasi*) | **ColdChainDashboard** (*Temperature Excursion*, *Batch FEFO Expiry*, *Log Sensor*) | **CorporateAssetDashboard** (*Mutasi Aset Aktif*, *Pending BAST 2-Pihak*, *Alih Kustodi*) |
| **Profil di `/admin/movements/create`** | Customer Last-Mile, Inter-Warehouse, Yard | Inter-Warehouse STO, Cross-Dock, Warehouse to Store, RTI, RMA | Cold Chain Food Transfer, Warehouse to Store, DSD/VMI, Recall | Corporate Asset Transfer (Non-Armada), Internal Unit, Van Stock, RMA |

### B. Uji End-to-End 1: Mutasi Aset Korporat Tanpa Armada & BAST 2-Pihak (`APP_CORPORATE_ASSET`)
1. Login sebagai **`admin.corp@marka.id`** (`password`), atau pilih **PT Arsalynk Aset Korporat** di switcher Super Admin.
2. Buka **Mutasi Aset & BAST → Buat Mutasi & BAST Baru** (`/admin/movements/create`).
   - Pastikan form **Moda Transportasi / Plat Truk / Driver otomatis disembunyikan** karena profil `Corporate Asset Transfer` bertipe non-armada (`requires_transport = false`).
   - Isi **Departemen/Lokasi Asal** (`Ruang IT Lt. 12`), **Tujuan** (`Divisi Finance Lt. 8`), tambah 1 item aset beserta **Serial Number** & **Asset Tag Corporate**, lalu klik **Simpan Movement Order**.
3. Di halaman **Detail Order** (`/admin/movements/{id}`):
   - Perhatikan dimensi status: **`2. Transport: NOT_REQUIRED`**.
   - Klik Stage Gates berurutan: **`APPROVED`** → **`DISPATCHED`** → **`ARRIVED`**.
   - Buka tab **Serah Terima BAST 2-Pihak**, isi nama penerima kustodi (misal `Rina Kartika (Finance)`), lalu klik **Simpan Serah Terima Kustodi**.
   - Klik Stage Gate **`COMPLETED`**.
   - Buka tab **ERP Outbox & Exceptions** dan pastikan event **`movement.asset_custody_transferred`** untuk target **`Asset Registry`** sudah tercatat.

### C. Kredensial Uji 3 Kategori Inti & Kanal Integrasi BSP
1. **`APP_3PL_UNIVERSAL` (PT Marka Logistik Universal)**:
   - **Email**: `admin.marka@marka.id` | **Password**: `password`
   - **Fokus**: Multi-Modal, Port Hauling, Depo Kontainer, Free-Time Demurrage Warning, OCR Settlement (Sopir-Kasir-AR).
2. **`APP_WAREHOUSE_DIST` (PT Sinergi Muda Arsa)**:
   - **Email**: `admin.sinergi@marka.id` | **Password**: `password`
   - **Fokus**: STO Antar-Gudang/Toko, Dock Turnaround, Rekonsiliasi 3-Event (Good, Damage, Shortage, Loss Cause).
3. **`APP_COLD_CHAIN_FOOD` (PT Segar Pangan Nusantara)**:
   - **Email**: `admin.food@marka.id` | **Password**: `password`
   - **Fokus**: Validasi Pre-Cooling, FEFO Compliant, IoT Telemetry Suhu Reefer, Strict ePOD (delivery_temp & seal_intact).
4. **Kanal Integrasi BSP (`has_bsp_integration = true`)**:
   - Akun Super Admin: `superadmin@boilerplate.com` (`rahasia123`) atau `admin.marka@marka.id`.
   - Modul BSP Car Carrier lama tetap aktif utuh di `/admin/deliveries`, `/admin/cars`, dan API v1 tanpa tercampur dengan 3 kategori inti.

---

## Skenario 7: Control Tower Real-Time, SLA Abnormalitas & Go-Live Readiness

### A. Traffic Light Control Tower (Hijau / Kuning / Merah)
1. Buka **Movement Control Tower** (`/admin/movements/control-tower`).
2. Perhatikan 3 ringkasan Traffic Light di bagian atas:
   - **Hijau (Normal)**: Berjalan sesuai ETA terencana dan bebas insiden aktif.
   - **Kuning (Peringatan)**: Waktu tunggu dock > 45 menit, keterlambatan tiba < 60 menit, peringatan Free-Time kontainer < 24 jam, atau pre-cooling belum lolos.
   - **Merah (Kritis)**: Insiden kritis aktif (`TEMP_EXCURSION`, `VEHICLE_BREAKDOWN`, dll) atau Free-Time kontainer sudah terlewati (Demurrage aktif).
3. Klik tombol filter warna untuk menyaring kartu order berdasarkan sinyal lampu.

### B. Pelaporan Abnormalitas Baku & Penyelesaian Tiket (Wajib Root Cause)
1. Di Control Tower, klik tombol **+ Laporkan Insiden Baru**.
2. Pilih Movement Order dan salah satu dari **10 Skenario Abnormalitas Baku**:
   - `LATE_DEPARTURE`, `VEHICLE_BREAKDOWN`, `QUANTITY_MISMATCH`, `ORIGIN_DETENTION`, `DEST_DETENTION`, `ROUTE_DEVIATION`, `LONG_STOP_IDLE`, `CARGO_DAMAGE_LOSS`, `DELIVERY_FAILED`, `SOP_VIOLATION` (ditambah `TEMP_EXCURSION` dan `DOOR_OPEN_ALERT` untuk Cold Chain).
3. Klik **Resolve** pada salah satu exception:
   - Sistem mewajibkan pengisian **Akar Masalah (Root Cause)** minimal 5 karakter sebelum tiket dapat ditutup.
4. Perhatikan pemantauan SLA otomatis pada setiap tiket:
   - **Acknowledge SLA**: Maksimal 15 menit.
   - **Intervensi CAPA SLA**: Maksimal 60 menit.

### C. Worker Dispatcher ERP Outbox & Audit Kesiapan Go-Live
1. **Dispatch Outbox ke Marka ERP**:
   ```bash
   # Mode simulasi (dry run tanpa kirim HTTP)
   php artisan movements:dispatch-outbox --dry-run

   # Kirim data outbox nyata ke webhook ERP
   php artisan movements:dispatch-outbox --limit=50
   ```
2. **Audit Kesiapan Arsitektur & Keamanan (Go-Live Readiness)**:
   ```bash
   php artisan marka:audit-readiness
   ```
   Menjalankan 6 pemeriksaan otomatis: 3 Blueprint Aktif, Integritas Perusahaan, User Scope, Isolasi 5 Tabel Kritis, Konfigurasi Integrasi, dan Antrean ERP Outbox.

---

## 8. Menjalankan Seluruh Rangkaian Pengujian Otomatis (PHPUnit)
```bash
npm run build
php artisan marka:audit-readiness
php artisan test tests/Feature/Movement
```
