<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LogisticsSeeder extends Seeder
{
    public function run()
    {
        $now = Carbon::now();

        // 1. ARMADAS
        $armadas = [
            ['code' => 'ARM-WB-01', 'name' => 'Tronton Wingbox 30T', 'type' => 'Wingbox', 'capacity_ton' => 30.0, 'total_units' => 12, 'status' => 'Aktif', 'description' => 'Armada kapasitas besar bukaan samping untuk efisiensi muat palet FMCG'],
            ['code' => 'ARM-TRL-02', 'name' => 'Trailer Container 40ft', 'type' => 'Trailer', 'capacity_ton' => 35.0, 'total_units' => 8, 'status' => 'Aktif', 'description' => 'Truk trailer penarik peti kemas ekspor impor dari/ke pelabuhan'],
            ['code' => 'ARM-TRN-03', 'name' => 'Tronton Bak Terbuka 25T', 'type' => 'Tronton', 'capacity_ton' => 25.0, 'total_units' => 10, 'status' => 'Aktif', 'description' => 'Spesialisasi angkut material konstruksi dan komoditas industri berat'],
            ['code' => 'ARM-FSO-04', 'name' => 'Fuso Fighter Box 15T', 'type' => 'Fuso', 'capacity_ton' => 15.0, 'total_units' => 14, 'status' => 'Aktif', 'description' => 'Truk medium duty untuk distribusi antar kota antar provinsi'],
            ['code' => 'ARM-CDD-05', 'name' => 'Colt Diesel Double (CDD) Long', 'type' => 'CDD', 'capacity_ton' => 8.5, 'total_units' => 20, 'status' => 'Aktif', 'description' => 'Armada 6 roda fleksibel untuk jalur non-tol dan pusat distribusi perkotaan'],
            ['code' => 'ARM-CDE-06', 'name' => 'Colt Diesel Engkel (CDE) Box', 'type' => 'CDE', 'capacity_ton' => 4.0, 'total_units' => 15, 'status' => 'Aktif', 'description' => 'Armada 4 roda untuk distribusi last mile dalam kota regulasi ganjil genap'],
            ['code' => 'ARM-REF-07', 'name' => 'Thermo King Reefer Chiller 20T', 'type' => 'Reefer', 'capacity_ton' => 20.0, 'total_units' => 6, 'status' => 'Aktif', 'description' => 'Truk berpendingin terkontrol suhu -20C s/d +15C untuk rantai dingin'],
            ['code' => 'ARM-BVN-08', 'name' => 'Blind Van High Roof Express', 'type' => 'Van', 'capacity_ton' => 1.5, 'total_units' => 8, 'status' => 'Aktif', 'description' => 'Kendaraan pengantaran cepat dokumen berharga dan sampel farmasi'],
        ];

        foreach ($armadas as $armada) {
            DB::table('armadas')->updateOrInsert(['code' => $armada['code']], array_merge($armada, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        // 2. MOBILS
        $mobils = [
            ['nopol' => 'B 9201 TXL', 'armada_type' => 'Wingbox', 'merk' => 'Hino Ranger 500 FL 260 JW', 'tahun' => 2023, 'odometer_km' => 74210, 'status' => 'Beroperasi', 'lokasi_pool' => 'Pool Cakung', 'stnk_valid_until' => '2027-05-14', 'kir_valid_until' => '2026-11-20', 'last_service_date' => '2026-09-15', 'next_service_date' => '2026-12-15'],
            ['nopol' => 'B 9482 KPA', 'armada_type' => 'Wingbox', 'merk' => 'Isuzu Giga FVM 34 U HP', 'tahun' => 2024, 'odometer_km' => 41200, 'status' => 'Beroperasi', 'lokasi_pool' => 'Pool Cakung', 'stnk_valid_until' => '2028-02-10', 'kir_valid_until' => '2027-01-12', 'last_service_date' => '2026-10-02', 'next_service_date' => '2027-01-02'],
            ['nopol' => 'B 9133 FSO', 'armada_type' => 'Fuso', 'merk' => 'Mitsubishi Fuso Fighter FM 65 FSL', 'tahun' => 2022, 'odometer_km' => 112450, 'status' => 'Beroperasi', 'lokasi_pool' => 'Pool Krapyak', 'stnk_valid_until' => '2026-12-08', 'kir_valid_until' => '2026-11-30', 'last_service_date' => '2026-08-20', 'next_service_date' => '2026-11-20'],
            ['nopol' => 'B 9755 UDF', 'armada_type' => 'Trailer', 'merk' => 'UD Trucks Quester GWE 370', 'tahun' => 2023, 'odometer_km' => 88120, 'status' => 'Beroperasi', 'lokasi_pool' => 'Pool Cakung', 'stnk_valid_until' => '2027-08-19', 'kir_valid_until' => '2027-02-15', 'last_service_date' => '2026-09-01', 'next_service_date' => '2026-12-01'],
            ['nopol' => 'L 9011 SBY', 'armada_type' => 'Wingbox', 'merk' => 'Hino Ranger 500 FLX', 'tahun' => 2024, 'odometer_km' => 38900, 'status' => 'Beroperasi', 'lokasi_pool' => 'Pool Rungkut', 'stnk_valid_until' => '2028-03-25', 'kir_valid_until' => '2027-03-10', 'last_service_date' => '2026-10-18', 'next_service_date' => '2027-01-18'],
            ['nopol' => 'L 8421 JAT', 'armada_type' => 'CDD', 'merk' => 'Mitsubishi Canter FE 84 HDL', 'tahun' => 2023, 'odometer_km' => 62150, 'status' => 'Standby di Pool', 'lokasi_pool' => 'Pool Rungkut', 'stnk_valid_until' => '2027-10-11', 'kir_valid_until' => '2027-04-05', 'last_service_date' => '2026-10-25', 'next_service_date' => '2027-01-25'],
            ['nopol' => 'D 8912 BDG', 'armada_type' => 'CDE', 'merk' => 'Isuzu Elf NLR 55 Tx', 'tahun' => 2022, 'odometer_km' => 93400, 'status' => 'Standby di Pool', 'lokasi_pool' => 'Pool Cimahi', 'stnk_valid_until' => '2026-11-30', 'kir_valid_until' => '2026-12-14', 'last_service_date' => '2026-09-10', 'next_service_date' => '2026-12-10'],
            ['nopol' => 'H 8112 SMG', 'armada_type' => 'Reefer', 'merk' => 'Hino Ranger Cold Thermo King', 'tahun' => 2024, 'odometer_km' => 29400, 'status' => 'Beroperasi', 'lokasi_pool' => 'Pool Krapyak', 'stnk_valid_until' => '2028-06-20', 'kir_valid_until' => '2027-05-18', 'last_service_date' => '2026-10-12', 'next_service_date' => '2027-01-12'],
            ['nopol' => 'B 9554 WNG', 'armada_type' => 'Wingbox', 'merk' => 'Mercedes-Benz Axor 2528 C', 'tahun' => 2023, 'odometer_km' => 84200, 'status' => 'Servis Rutin', 'lokasi_pool' => 'Pool Cakung', 'stnk_valid_until' => '2027-07-04', 'kir_valid_until' => '2026-11-28', 'last_service_date' => '2026-11-05', 'next_service_date' => '2026-11-15'],
            ['nopol' => 'BK 8190 MDN', 'armada_type' => 'Tronton', 'merk' => 'Hino 500 FM 280 JD', 'tahun' => 2022, 'odometer_km' => 128900, 'status' => 'Standby di Pool', 'lokasi_pool' => 'Pool Belawan', 'stnk_valid_until' => '2026-12-31', 'kir_valid_until' => '2027-01-30', 'last_service_date' => '2026-08-30', 'next_service_date' => '2026-11-30'],
            ['nopol' => 'B 9381 KLM', 'armada_type' => 'Van', 'merk' => 'Toyota HiAce Premio High Roof', 'tahun' => 2024, 'odometer_km' => 21300, 'status' => 'Beroperasi', 'lokasi_pool' => 'Pool Cakung', 'stnk_valid_until' => '2028-09-12', 'kir_valid_until' => '2027-08-10', 'last_service_date' => '2026-10-30', 'next_service_date' => '2027-01-30'],
            ['nopol' => 'BE 9042 LMG', 'armada_type' => 'CDD', 'merk' => 'Mitsubishi Canter FE 74 HD', 'tahun' => 2023, 'odometer_km' => 59800, 'status' => 'Standby di Pool', 'lokasi_pool' => 'Pool Lampung', 'stnk_valid_until' => '2027-04-16', 'kir_valid_until' => '2027-02-22', 'last_service_date' => '2026-09-22', 'next_service_date' => '2026-12-22'],
        ];

        foreach ($mobils as $mobil) {
            DB::table('mobils')->updateOrInsert(['nopol' => $mobil['nopol']], array_merge($mobil, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        // 3. CUSTOMERS
        $customers = [
            ['customer_code' => 'CUST-INDF-01', 'name' => 'PT Indofood CBP Sukses Makmur Tbk', 'contact_person' => 'Bambang Supriyanto', 'phone' => '+62 21 5795 8822', 'email' => 'logistics@indofood.co.id', 'city' => 'Jakarta Utara', 'address' => 'Jl. Ancol Barat VIII No. 1, Pademangan'],
            ['customer_code' => 'CUST-UNVR-02', 'name' => 'PT Unilever Indonesia Tbk', 'contact_person' => 'Dewi Anggraini', 'phone' => '+62 21 8082 7000', 'email' => 'supplychain@unilever.co.id', 'city' => 'Tangerang', 'address' => 'Grha Unilever, BSD City Green Office Park Kav 3'],
            ['customer_code' => 'CUST-MYOR-03', 'name' => 'PT Mayora Indah Tbk', 'contact_person' => 'Hendrik Kurniawan', 'phone' => '+62 21 565 5320', 'email' => 'distribution@mayora.co.id', 'city' => 'Tangerang', 'address' => 'Jl. Tomang Raya No. 21-23'],
            ['customer_code' => 'CUST-WNGS-04', 'name' => 'PT Wings Surya', 'contact_person' => 'Sutanto Wijaya', 'phone' => '+62 31 532 5000', 'email' => 'logistics@wingscorp.com', 'city' => 'Surabaya', 'address' => 'Jl. Kalisosok Kidul No. 2, Krembangan'],
            ['customer_code' => 'CUST-KLBF-05', 'name' => 'PT Kalbe Farma Tbk', 'contact_person' => 'dr. Ronald Santoso', 'phone' => '+62 21 4287 3888', 'email' => 'coldchain@kalbe.co.id', 'city' => 'Cikarang', 'address' => 'Kawasan Industri Delta Silicon II, Lippo Cikarang'],
            ['customer_code' => 'CUST-AHM-06', 'name' => 'PT Astra Honda Motor', 'contact_person' => 'Ferry Pratama', 'phone' => '+62 21 651 8080', 'email' => 'parts-logistics@astra-honda.com', 'city' => 'Jakarta Utara', 'address' => 'Jl. Laksda Yos Sudarso, Sunter I'],
            ['customer_code' => 'CUST-DNN-07', 'name' => 'PT Tirta Investama (Danone Aqua)', 'contact_person' => 'Nurul Hidayah', 'phone' => '+62 21 2996 1000', 'email' => 'distribution@danone.com', 'city' => 'Jakarta Selatan', 'address' => 'Cyber 2 Tower Lt. 12, Jl. HR Rasuna Said'],
            ['customer_code' => 'CUST-NSTL-08', 'name' => 'PT Nestle Indonesia', 'contact_person' => 'Arif Budiman', 'phone' => '+62 21 7883 6000', 'email' => 'sc.ops@nestle.com', 'city' => 'Karawang', 'address' => 'Kawasan Industri Surya Cipta Kav. I-28'],
        ];

        foreach ($customers as $cust) {
            DB::table('customers')->updateOrInsert(['customer_code' => $cust['customer_code']], array_merge($cust, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        // 4. CARGOS
        $cargos = [
            ['cargo_code' => 'CRG-FMCG-01', 'name' => 'Consumer Goods (FMCG Palletized)', 'category' => 'Fast Moving Consumer Goods', 'handling_type' => 'Dry Cargo / Box Truck', 'description' => 'Produk makanan ringan, sabun, sampo yang telah tersusun rapi di atas palet kayu'],
            ['cargo_code' => 'CRG-BEV-02', 'name' => 'Minuman Kemasan Botol & Galon', 'category' => 'Beverages', 'handling_type' => 'Heavy Duty Strapping', 'description' => 'Muatan air mineral kemasan dan RTD tea berbobot jenis tinggi'],
            ['cargo_code' => 'CRG-COLD-03', 'name' => 'Frozen Food & Vaksin Farmasi', 'category' => 'Perishable / Pharma', 'handling_type' => 'Cold Chain Controlled (-18C)', 'description' => 'Daging beku olahan, es krim, dan vaksin biologis dengan perekam suhu IoT continuous'],
            ['cargo_code' => 'CRG-ELEC-04', 'name' => 'Komponen Otomotif & Spare Parts', 'category' => 'Automotive', 'handling_type' => 'Shockproof Handling', 'description' => 'Suku cadang presisi mesin dan bodi mobil dengan proteksi anti-benturan'],
            ['cargo_code' => 'CRG-CHM-05', 'name' => 'Bahan Kimia Industri Non-Hazardous', 'category' => 'Industrial Goods', 'handling_type' => 'Sealed Drum Container', 'description' => 'Bahan baku deterjen dan polimer industri dalam drum bersegel'],
            ['cargo_code' => 'CRG-COMM-06', 'name' => 'Minyak Goreng & Margarin Karton', 'category' => 'Edible Oils', 'handling_type' => 'Dry Container Box', 'description' => 'Karton minyak goreng sawit kemasan bantal dan pouch stand-up'],
        ];

        foreach ($cargos as $cargo) {
            DB::table('cargos')->updateOrInsert(['cargo_code' => $cargo['cargo_code']], array_merge($cargo, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        // 5. DRIVERS
        $drivers = [
            ['nip' => 'DRV-BSP-001', 'name' => 'Budi Santoso', 'no_sim' => 'SIM-B2U-92183921', 'sim_type' => 'SIM B2 Umum', 'phone' => '+62 812-8821-9921', 'emergency_contact' => 'Siti Aminah (+62 813-1122-3344)', 'status' => 'On Duty', 'assigned_truck' => 'B 9201 TXL', 'rating' => 4.95, 'trips_completed' => 142],
            ['nip' => 'DRV-BSP-002', 'name' => 'Agus Hendra Kusuma', 'no_sim' => 'SIM-B2U-88217342', 'sim_type' => 'SIM B2 Umum', 'phone' => '+62 813-7721-0012', 'emergency_contact' => 'Rina Wijayanti (+62 812-9988-7766)', 'status' => 'On Duty', 'assigned_truck' => 'B 9482 KPA', 'rating' => 4.88, 'trips_completed' => 128],
            ['nip' => 'DRV-BSP-003', 'name' => 'Joko Widodo Supri', 'no_sim' => 'SIM-B2U-77219941', 'sim_type' => 'SIM B2 Umum', 'phone' => '+62 811-9281-2210', 'emergency_contact' => 'Hartini (+62 811-2233-4455)', 'status' => 'On Duty', 'assigned_truck' => 'B 9133 FSO', 'rating' => 4.92, 'trips_completed' => 165],
            ['nip' => 'DRV-BSP-004', 'name' => 'Hendra Gunawan', 'no_sim' => 'SIM-B2U-66120931', 'sim_type' => 'SIM B2 Umum', 'phone' => '+62 856-7788-9900', 'emergency_contact' => 'Dewi Puspa (+62 856-1122-3344)', 'status' => 'On Duty', 'assigned_truck' => 'B 9755 UDF', 'rating' => 4.85, 'trips_completed' => 114],
            ['nip' => 'DRV-BSP-005', 'name' => 'Slamet Riyadi', 'no_sim' => 'SIM-B2U-55210928', 'sim_type' => 'SIM B2 Umum', 'phone' => '+62 812-4455-6677', 'emergency_contact' => 'Endang (+62 812-7788-9900)', 'status' => 'On Duty', 'assigned_truck' => 'L 9011 SBY', 'rating' => 4.98, 'trips_completed' => 189],
            ['nip' => 'DRV-BSP-006', 'name' => 'Bambang Irawan', 'no_sim' => 'SIM-B2U-44120982', 'sim_type' => 'SIM B2 Umum', 'phone' => '+62 813-8899-0011', 'emergency_contact' => 'Sri Rejeki (+62 813-2233-4455)', 'status' => 'Siap Jalan', 'assigned_truck' => 'L 8421 JAT', 'rating' => 4.78, 'trips_completed' => 98],
            ['nip' => 'DRV-BSP-007', 'name' => 'Ahmad Fauzi', 'no_sim' => 'SIM-B1-33219082', 'sim_type' => 'SIM B1 Umum', 'phone' => '+62 878-1122-3344', 'emergency_contact' => 'Nur Aini (+62 878-5566-7788)', 'status' => 'Siap Jalan', 'assigned_truck' => 'D 8912 BDG', 'rating' => 4.82, 'trips_completed' => 87],
            ['nip' => 'DRV-BSP-008', 'name' => 'Wahyu Hidayat', 'no_sim' => 'SIM-B2U-22190981', 'sim_type' => 'SIM B2 Umum', 'phone' => '+62 812-3344-5566', 'emergency_contact' => 'Yuni Astuti (+62 812-9900-1122)', 'status' => 'On Duty', 'assigned_truck' => 'H 8112 SMG', 'rating' => 4.91, 'trips_completed' => 156],
            ['nip' => 'DRV-BSP-009', 'name' => 'Dedi Suryadi', 'no_sim' => 'SIM-B2U-11029831', 'sim_type' => 'SIM B2 Umum', 'phone' => '+62 813-6677-8899', 'emergency_contact' => 'Fitriani (+62 813-4455-6677)', 'status' => 'Istirahat', 'assigned_truck' => 'B 9554 WNG', 'rating' => 4.75, 'trips_completed' => 102],
            ['nip' => 'DRV-BSP-010', 'name' => 'Rahmat Hidayatullah', 'no_sim' => 'SIM-B2U-99210982', 'sim_type' => 'SIM B2 Umum', 'phone' => '+62 812-9988-1122', 'emergency_contact' => 'Mariana (+62 812-3322-1100)', 'status' => 'Siap Jalan', 'assigned_truck' => 'BK 8190 MDN', 'rating' => 4.89, 'trips_completed' => 134],
            ['nip' => 'DRV-BSP-011', 'name' => 'Eko Prasetyo', 'no_sim' => 'SIM-A-88219028', 'sim_type' => 'SIM A Umum', 'phone' => '+62 857-1122-4455', 'emergency_contact' => 'Wulandari (+62 857-8899-0011)', 'status' => 'On Duty', 'assigned_truck' => 'B 9381 KLM', 'rating' => 4.94, 'trips_completed' => 76],
            ['nip' => 'DRV-BSP-012', 'name' => 'Supriyadi Santoso', 'no_sim' => 'SIM-B2U-77129034', 'sim_type' => 'SIM B2 Umum', 'phone' => '+62 812-5566-7788', 'emergency_contact' => 'Murtini (+62 812-1133-5577)', 'status' => 'Siap Jalan', 'assigned_truck' => 'BE 9042 LMG', 'rating' => 4.80, 'trips_completed' => 91],
        ];

        foreach ($drivers as $driver) {
            DB::table('drivers')->updateOrInsert(['nip' => $driver['nip']], array_merge($driver, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        // 6. ABNORMAL TRIPS
        $abnormals = [
            [
                'incident_no' => 'INC-2026-11-001',
                'shipment_no' => 'SHP-202611-0001',
                'driver_name' => 'Budi Santoso',
                'nopol' => 'B 9201 TXL',
                'incident_type' => 'Kemacetan Ekstrem Akibat Kecelakaan',
                'severity' => 'Medium',
                'location' => 'Tol Cipali KM 108 Jalur B arah Cirebon',
                'reported_at' => $now->copy()->subHours(3),
                'status' => 'Investigasi',
                'description' => 'Arus lalu lintas berhenti total selama 2 jam akibat kecelakaan truk kontainer di KM 109. Estimasi delay kedatangan 180 menit.',
                'action_taken' => 'Koordinasi dengan customer service Indofood dan update ETA baru ke penerima di Surabaya.',
            ],
            [
                'incident_no' => 'INC-2026-11-002',
                'shipment_no' => 'SHP-202611-0003',
                'driver_name' => 'Joko Widodo Supri',
                'nopol' => 'B 9133 FSO',
                'incident_type' => 'Ban Belakang Kiri Pecah',
                'severity' => 'Low',
                'location' => 'Bahu Jalan Tol Trans Jawa KM 245 Pejagan',
                'reported_at' => $now->copy()->subHours(6),
                'status' => 'Selesai',
                'description' => 'Ban luar kiri belakang robek terkena serpihan besi. Driver menepi dengan selamat di bahu jalan dan memasang segitiga pengaman.',
                'action_taken' => 'Penggantian ban cadangan selesai oleh tim montir patroli jalan tol. Truk melanjutkan perjalanan.',
            ],
            [
                'incident_no' => 'INC-2026-11-003',
                'shipment_no' => 'SHP-202611-0008',
                'driver_name' => 'Wahyu Hidayat',
                'nopol' => 'H 8112 SMG',
                'incident_type' => 'Fluktuasi Suhu Pendingin Chiller',
                'severity' => 'High',
                'location' => 'Rest Area KM 379A Batang',
                'reported_at' => $now->copy()->subHours(1),
                'status' => 'Tertangani',
                'description' => 'Sensor IoT mendeteksi kenaikan suhu boks pendingin dari -18C naik menjadi -12C karena saklar kompresor kendur.',
                'action_taken' => 'Driver melakukan restart genset thermo unit dan memeriksa koneksi termostat. Suhu kembali normal ke -18.5C.',
            ],
            [
                'incident_no' => 'INC-2026-11-004',
                'shipment_no' => 'SHP-202611-0012',
                'driver_name' => 'Slamet Riyadi',
                'nopol' => 'L 9011 SBY',
                'incident_type' => 'Deviasi Rute Geofence',
                'severity' => 'Medium',
                'location' => 'Jalur Arteri Pantura Kudus-Pati',
                'reported_at' => $now->copy()->subDays(1),
                'status' => 'Selesai',
                'description' => 'Truk keluar dari koridor geofence tol utama sejauh 8 km. Dikonfirmasi driver karena adanya perbaikan jembatan tol.',
                'action_taken' => 'Disetujui oleh dispatcher logistik dan koridor monitoring disesuaikan.',
            ],
            [
                'incident_no' => 'INC-2026-11-005',
                'shipment_no' => 'SHP-202611-0015',
                'driver_name' => 'Ahmad Fauzi',
                'nopol' => 'D 8912 BDG',
                'incident_type' => 'Kerusakan Alternator Aki Mobil',
                'severity' => 'Critical',
                'location' => 'Tol Purbaleunyi KM 115 Padalarang',
                'reported_at' => $now->copy()->subDays(2),
                'status' => 'Selesai',
                'description' => 'Lampu indikator aki menyala dan tenaga mesin berkurang drastis di tanjakan tol Cipularang.',
                'action_taken' => 'Towing darurat ke bengkel rekanan BSP Cimahi, armada pengganti B 9381 KLM dikerahkan untuk oper muat.',
            ],
        ];

        foreach ($abnormals as $abnormal) {
            DB::table('abnormal_trips')->updateOrInsert(['incident_no' => $abnormal['incident_no']], array_merge($abnormal, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        // 7. READINESS CHECKS
        $readiness = [
            ['check_no' => 'RDN-2026-1101', 'nopol' => 'B 9201 TXL', 'driver_name' => 'Budi Santoso', 'pool_name' => 'Pool Cakung Jakarta', 'check_date' => '2026-11-10', 'status' => 'PASS', 'brake_check' => 'Baik', 'tire_check' => 'Baik', 'engine_oil_check' => 'Baik', 'light_check' => 'Baik', 'documents_check' => 'Lengkap', 'safety_kit_check' => 'Lengkap', 'checked_by' => 'Rahmat Inspector', 'notes' => 'Kondisi kendaraan sangat prima, tekanan angin ban 115 psi seimbang.'],
            ['check_no' => 'RDN-2026-1102', 'nopol' => 'B 9482 KPA', 'driver_name' => 'Agus Hendra Kusuma', 'pool_name' => 'Pool Cakung Jakarta', 'check_date' => '2026-11-10', 'status' => 'PASS', 'brake_check' => 'Baik', 'tire_check' => 'Baik', 'engine_oil_check' => 'Baik', 'light_check' => 'Baik', 'documents_check' => 'Lengkap', 'safety_kit_check' => 'Lengkap', 'checked_by' => 'Rahmat Inspector', 'notes' => 'Segel pintu boks wingbox terpasang sempurna.'],
            ['check_no' => 'RDN-2026-1103', 'nopol' => 'B 9133 FSO', 'driver_name' => 'Joko Widodo Supri', 'pool_name' => 'Pool Krapyak Semarang', 'check_date' => '2026-11-09', 'status' => 'PASS', 'brake_check' => 'Baik', 'tire_check' => 'Baik', 'engine_oil_check' => 'Baik', 'light_check' => 'Baik', 'documents_check' => 'Lengkap', 'safety_kit_check' => 'Lengkap', 'checked_by' => 'Gunawan Checker', 'notes' => 'KIR aktif hingga akhir bulan, STNK lengkap di dompet unit.'],
            ['check_no' => 'RDN-2026-1104', 'nopol' => 'B 9554 WNG', 'driver_name' => 'Dedi Suryadi', 'pool_name' => 'Pool Cakung Jakarta', 'check_date' => '2026-11-08', 'status' => 'WARNING', 'brake_check' => 'Perlu Stel', 'tire_check' => 'Tipis Samping', 'engine_oil_check' => 'Baik', 'light_check' => 'Lampu Sen Kiri Mati', 'documents_check' => 'Lengkap', 'safety_kit_check' => 'Lengkap', 'checked_by' => 'Rahmat Inspector', 'notes' => 'Ditahan untuk servis berkala dan penggantian bohlam sen sebelum rilis.'],
            ['check_no' => 'RDN-2026-1105', 'nopol' => 'H 8112 SMG', 'driver_name' => 'Wahyu Hidayat', 'pool_name' => 'Pool Krapyak Semarang', 'check_date' => '2026-11-10', 'status' => 'PASS', 'brake_check' => 'Baik', 'tire_check' => 'Baik', 'engine_oil_check' => 'Baik', 'light_check' => 'Baik', 'documents_check' => 'Lengkap', 'safety_kit_check' => 'Lengkap', 'checked_by' => 'Gunawan Checker', 'notes' => 'Kalibrasi temperatur thermo king lulus uji -20 derajat Celsius.'],
            ['check_no' => 'RDN-2026-1106', 'nopol' => 'L 9011 SBY', 'driver_name' => 'Slamet Riyadi', 'pool_name' => 'Pool Rungkut Surabaya', 'check_date' => '2026-11-09', 'status' => 'PASS', 'brake_check' => 'Baik', 'tire_check' => 'Baik', 'engine_oil_check' => 'Baik', 'light_check' => 'Baik', 'documents_check' => 'Lengkap', 'safety_kit_check' => 'Lengkap', 'checked_by' => 'Bambang QC', 'notes' => 'Unit siap angkut rute Surabaya - Cikarang.'],
        ];

        foreach ($readiness as $check) {
            DB::table('readiness_checks')->updateOrInsert(['check_no' => $check['check_no']], array_merge($check, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        // 8. POOLS
        $pools = [
            ['code' => 'POOL-CKG-01', 'name' => 'Pool Utama Cakung - Jakarta Timur', 'city' => 'Jakarta Timur', 'address' => 'Kawasan Industri Pulogadung / Cakung Cilincing Raya KM 2.5', 'capacity_units' => 60, 'current_units' => 22, 'pic_name' => 'Haji Suryana', 'pic_phone' => '+62 811-9012-3344', 'coordinates' => '-6.1754,106.9452'],
            ['code' => 'POOL-SBY-02', 'name' => 'Pool Hub Rungkut Industri - Surabaya', 'city' => 'Surabaya', 'address' => 'Kawasan Industri SIER, Jl. Rungkut Industri Raya No. 45', 'capacity_units' => 45, 'current_units' => 18, 'pic_name' => 'Bambang Sudarsono', 'pic_phone' => '+62 812-3112-9900', 'coordinates' => '-7.3242,112.7561'],
            ['code' => 'POOL-SMG-03', 'name' => 'Pool Transit Krapyak - Semarang', 'city' => 'Semarang', 'address' => 'Jl. Siliwangi No. 512, Kawasan Industri Krapyak', 'capacity_units' => 35, 'current_units' => 12, 'pic_name' => 'Gunawan Wibowo', 'pic_phone' => '+62 813-2554-1122', 'coordinates' => '-6.9922,110.3712'],
            ['code' => 'POOL-BDG-04', 'name' => 'Pool Depo Cimahi - Bandung', 'city' => 'Bandung / Cimahi', 'address' => 'Jl. Mahar Martanegara No. 88, Leuwigajah', 'capacity_units' => 25, 'current_units' => 8, 'pic_name' => 'Asep Saepudin', 'pic_phone' => '+62 818-0922-3311', 'coordinates' => '-6.8924,107.5381'],
            ['code' => 'POOL-BLW-05', 'name' => 'Pool Sumatera Belawan - Medan', 'city' => 'Medan', 'address' => 'Kawasan Industri KIM 2, Mabar / Belawan Port Access', 'capacity_units' => 30, 'current_units' => 10, 'pic_name' => 'Zulkifli Lubis', 'pic_phone' => '+62 812-6011-2233', 'coordinates' => '3.6789,98.6821'],
            ['code' => 'POOL-LMG-06', 'name' => 'Pool Transit Panjang - Bandar Lampung', 'city' => 'Bandar Lampung', 'address' => 'Jl. Soekarno-Hatta Bypass KM 12, Panjang', 'capacity_units' => 20, 'current_units' => 6, 'pic_name' => 'Hendra Setiawan', 'pic_phone' => '+62 813-7922-1144', 'coordinates' => '-5.4512,105.3211'],
        ];

        foreach ($pools as $pool) {
            DB::table('pools')->updateOrInsert(['code' => $pool['code']], array_merge($pool, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        // 9. CHECKPOINTS
        $checkpoints = [
            ['code' => 'CP-CKP-01', 'name' => 'Gerbang Tol Cikampek Utama KM 70', 'type' => 'Gerbang Tol', 'city' => 'Karawang', 'province' => 'Jawa Barat', 'operating_hours' => '24 Jam Nonstop', 'pic_name' => 'Patroli Cikampek', 'pic_phone' => '+62 264-828811'],
            ['code' => 'CP-PLK-02', 'name' => 'Rest Area KM 207A Tol Palikanci', 'type' => 'Rest Area & Weigh Station', 'city' => 'Cirebon', 'province' => 'Jawa Barat', 'operating_hours' => '24 Jam Nonstop', 'pic_name' => 'Pos Logistik Cirebon', 'pic_phone' => '+62 231-482210'],
            ['code' => 'CP-KLK-03', 'name' => 'Gerbang Tol Kalikangkung KM 414', 'type' => 'Gerbang Tol / Check Point', 'city' => 'Semarang', 'province' => 'Jawa Tengah', 'operating_hours' => '24 Jam Nonstop', 'pic_name' => 'Pos Mandiri BSP Semarang', 'pic_phone' => '+62 24-7601290'],
            ['code' => 'CP-BTG-04', 'name' => 'Rest Area KM 379A Tol Batang-Semarang', 'type' => 'Rest Area & Inspeksi Ban', 'city' => 'Batang', 'province' => 'Jawa Tengah', 'operating_hours' => '24 Jam Nonstop', 'pic_name' => 'Tim Checker Batang', 'pic_phone' => '+62 285-391200'],
            ['code' => 'CP-SRG-05', 'name' => 'Rest Area KM 575A Tol Solo-Ngawi', 'type' => 'Rest Area & Pos Fisik Driver', 'city' => 'Sragen / Ngawi', 'province' => 'Jawa Timur', 'operating_hours' => '24 Jam Nonstop', 'pic_name' => 'Pos Pantau Ngawi', 'pic_phone' => '+62 351-748911'],
            ['code' => 'CP-WAR-06', 'name' => 'Gerbang Tol Waru Utama Surabaya', 'type' => 'Gerbang Tol / Final Check', 'city' => 'Surabaya / Sidoarjo', 'province' => 'Jawa Timur', 'operating_hours' => '24 Jam Nonstop', 'pic_name' => 'Supervisor Dispatch SBY', 'pic_phone' => '+62 31-8531122'],
            ['code' => 'CP-MRK-07', 'name' => 'Pelabuhan Penyeberangan ASDP Merak', 'type' => 'Pelabuhan Penyeberangan Antar Pulau', 'city' => 'Cilegon', 'province' => 'Banten', 'operating_hours' => '24 Jam Nonstop', 'pic_name' => 'Koordinator Tiket Kapal Merak', 'pic_phone' => '+62 254-571000'],
            ['code' => 'CP-BKU-08', 'name' => 'Pelabuhan Penyeberangan ASDP Bakauheni', 'type' => 'Pelabuhan Penyeberangan Antar Pulau', 'city' => 'Lampung Selatan', 'province' => 'Lampung', 'operating_hours' => '24 Jam Nonstop', 'pic_name' => 'Koordinator Transit Bakauheni', 'pic_phone' => '+62 727-331200'],
            ['code' => 'CP-PST-09', 'name' => 'Gerbang Tol Pasteur Bandung', 'type' => 'Gerbang Tol', 'city' => 'Bandung', 'province' => 'Jawa Barat', 'operating_hours' => '24 Jam Nonstop', 'pic_name' => 'Pos Pantau Pasteur', 'pic_phone' => '+62 22-2018899'],
            ['code' => 'CP-NGR-10', 'name' => 'Pos Pantau Jalur Arteri Nagreg', 'type' => 'Check Point Mandiri Arteri', 'city' => 'Kabupaten Bandung', 'province' => 'Jawa Barat', 'operating_hours' => '06:00 - 22:00', 'pic_name' => 'Posko Nagreg BSP', 'pic_phone' => '+62 22-7951234'],
        ];

        foreach ($checkpoints as $cp) {
            DB::table('checkpoints')->updateOrInsert(['code' => $cp['code']], array_merge($cp, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }
}

