<?php

namespace Database\Seeders;

use App\Models\Shipment;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    public function run()
    {
        $companies = [
            ['name' => 'PT Kimia Farma Tbk', 'city' => 'Jakarta Barat', 'phone' => '+62 21-4609812', 'type' => 'Farmasi & Medis'],
            ['name' => 'PT Indofood CBP Sukses Makmur', 'city' => 'Cikarang', 'phone' => '+62 21-8934500', 'type' => 'FMCG Makanan'],
            ['name' => 'PT Astra Otoparts Tbk', 'city' => 'Tangerang', 'phone' => '+62 21-4603550', 'type' => 'Otomotif OEM'],
            ['name' => 'PT Mayora Indah Tbk', 'city' => 'Surabaya', 'phone' => '+62 21-5655320', 'type' => 'Makanan Ringan'],
            ['name' => 'CV Citra Tekstil Prima', 'city' => 'Bandung', 'phone' => '+62 22-6650911', 'type' => 'Tekstil & Garment'],
            ['name' => 'PT Kalbe Farma Tbk', 'city' => 'Bekasi Timur', 'phone' => '+62 21-42873888', 'type' => 'Farmasi Suhu Dingin'],
            ['name' => 'PT Bio Farma (Persero)', 'city' => 'Bandung', 'phone' => '+62 22-2033755', 'type' => 'Vaksin Cold Chain'],
            ['name' => 'PT Unilever Indonesia Tbk', 'city' => 'Jakarta Utara', 'phone' => '+62 21-80827000', 'type' => 'Consumer Goods'],
            ['name' => 'PT Danone Aqua Indonesia', 'city' => 'Bogor', 'phone' => '+62 21-8290123', 'type' => 'Minuman Kemasan'],
            ['name' => 'PT Semen Indonesia (Persero) Tbk', 'city' => 'Gresik', 'phone' => '+62 31-3981732', 'type' => 'Material Konstruksi'],
            ['name' => 'PT Polytron Electronics', 'city' => 'Kudus', 'phone' => '+62 291-431001', 'type' => 'Elektronik & Perangkat'],
            ['name' => 'PT Gudang Garam Tbk', 'city' => 'Kediri', 'phone' => '+62 354-682021', 'type' => 'Distribusi Retail']
        ];

        $receivers = [
            ['name' => 'RSUP Dr. Sardjito', 'city' => 'Yogyakarta', 'phone' => '+62 274-587333'],
            ['name' => 'Distribution Hub Semarang', 'city' => 'Semarang', 'phone' => '+62 24-7619022'],
            ['name' => 'PT Denso Indonesia Plant 2', 'city' => 'Bekasi', 'phone' => '+62 21-8980111'],
            ['name' => 'Gudang Makmur Jaya Denpasar', 'city' => 'Denpasar', 'phone' => '+62 361-428900'],
            ['name' => 'Sentra Garment Nusantara', 'city' => 'Solo', 'phone' => '+62 271-645012'],
            ['name' => 'Gudang Farmasi Sentral Kalbe', 'city' => 'Surabaya', 'phone' => '+62 31-8438901'],
            ['name' => 'Dinas Kesehatan Prov. Jawa Timur', 'city' => 'Surabaya', 'phone' => '+62 31-5021450'],
            ['name' => 'PT Sumber Alfaria Trijaya (DC Medan)', 'city' => 'Medan', 'phone' => '+62 61-6851200'],
            ['name' => 'Logistik Sentral Makassar', 'city' => 'Makassar', 'phone' => '+62 411-445890'],
            ['name' => 'Gudang Kargo Hub Palembang', 'city' => 'Palembang', 'phone' => '+62 711-561230'],
            ['name' => 'Depo Retail Balikpapan', 'city' => 'Balikpapan', 'phone' => '+62 542-761902'],
            ['name' => 'Sentral Niaga Lampung', 'city' => 'Bandar Lampung', 'phone' => '+62 721-789012']
        ];

        $fleets = [
            ['type' => 'Fuso Canter Box', 'plate' => 'B 9182 UEK'],
            ['type' => 'Hino Wingbox 30ft', 'plate' => 'B 9441 KXT'],
            ['type' => 'Isuzu Elf CDD Box', 'plate' => 'B 9012 BCF'],
            ['type' => 'Trailer 40ft Flatbed Box', 'plate' => 'DK 8812 AB'],
            ['type' => 'Mitsubishi Colt Diesel CDE', 'plate' => 'D 8122 YZ'],
            ['type' => 'Fuso Fighter FN Box', 'plate' => 'B 9721 JKI'],
            ['type' => 'Thermo King Cold Box', 'plate' => 'D 9901 AB'],
            ['type' => 'Container 40ft High Cube', 'plate' => 'BK 8192 CD'],
            ['type' => 'Hino Ranger 500 FL', 'plate' => 'L 9022 UV'],
            ['type' => 'UD Trucks Quester GKE', 'plate' => 'B 9550 PQR']
        ];

        $drivers = [
            ['name' => 'Bambang Sudarsono', 'phone' => '+62 812-8821-9011'],
            ['name' => 'Hendra Gunawan', 'phone' => '+62 813-7761-2309'],
            ['name' => 'Dedi Kusuma', 'phone' => '+62 852-1190-4433'],
            ['name' => 'I Wayan Kertayasa', 'phone' => '+62 819-3301-9876'],
            ['name' => 'Asep Ridwan', 'phone' => '+62 821-1904-8832'],
            ['name' => 'Supriyanto', 'phone' => '+62 815-6672-1094'],
            ['name' => 'Ahmad Fauzi', 'phone' => '+62 812-4411-9988'],
            ['name' => 'Tumpal Hutapea', 'phone' => '+62 813-9002-1144'],
            ['name' => 'Joko Prasetyo', 'phone' => '+62 817-2201-9988'],
            ['name' => 'M. Ridwan', 'phone' => '+62 856-7788-1290']
        ];

        $services = [
            'FTL Kargo Ekspedisi',
            'Just-in-Time Automotive Logistics',
            'Cold Chain Vaccine & Pharma',
            'Consumer Goods FMCG Distribution',
            'Kargo Tekstil & Bahan Baku',
            'Inter-island Roro Trucking'
        ];

        // 1. Featured active shipments for this week (November 2026)
        $featured = [
            [
                'resi' => 'BSP-2026-8901',
                'sender' => 'PT Kimia Farma Tbk',
                'sender_address' => 'Jl. Rawagelam V No. 9, Kawasan Industri Pulogadung, Jakarta Timur',
                'sender_phone' => '+62 21-4609812',
                'receiver' => 'RSUP Dr. Sardjito',
                'receiver_address' => 'Jl. Kesehatan No. 1, Sekip, Sinduadi, Mlati, Sleman, D.I. Yogyakarta 55281',
                'receiver_phone' => '+62 274-587333',
                'origin' => 'Jakarta Barat',
                'destination' => 'Yogyakarta',
                'fleet' => 'Fuso Canter Box',
                'fleet_plate' => 'B 9182 UEK',
                'driver' => 'Bambang Sudarsono',
                'driver_phone' => '+62 812-8821-9011',
                'service_type' => 'FTL Kargo Farmasi Berpendingin',
                'weight_kg' => 4250.00,
                'status' => 'IN_TRANSIT',
                'status_label' => 'Dalam Perjalanan',
                'eta' => 'Hari ini, 20:30 WIB',
                'progress' => 75,
                'created_at' => Carbon::parse('2026-11-10 08:15:00'),
                'notes' => 'Muatan obat-obatan dan vaksin suhu terkontrol 2 - 8°C. Handle with care.',
                'checkpoints' => [
                    [
                        'status' => 'DALAM PERJALANAN',
                        'location' => 'Tol Cipali KM 102 - Subang, Jawa Barat',
                        'timestamp' => '10 Nov 2026 - 14:48 WIB',
                        'description' => 'Armada melewati checkpoint gerbang tol dan melanjutkan rute menuju Jawa Tengah.',
                        'isCompleted' => true,
                        'isCurrent' => true
                    ],
                    [
                        'status' => 'BERANGKAT DARI HUB',
                        'location' => 'Sorting Hub Utama Cakung, Jakarta Timur',
                        'timestamp' => '10 Nov 2026 - 11:20 WIB',
                        'description' => 'Muatan telah diverifikasi dan disegel. Berangkat dengan Surat Jalan SJ-BSP-8901.',
                        'isCompleted' => true,
                        'isCurrent' => false
                    ],
                    [
                        'status' => 'SORTING & MANIFEST',
                        'location' => 'Warehouse Pusat Logistik Jakarta Barat',
                        'timestamp' => '10 Nov 2026 - 09:45 WIB',
                        'description' => 'Paket kargo farmasi telah ditimbang dan dimasukkan ke manifest kendaraan Fuso B 9182 UEK.',
                        'isCompleted' => true,
                        'isCurrent' => false
                    ],
                    [
                        'status' => 'PENJEMPUTAN SELESAI',
                        'location' => 'Fasilitas Pabrik PT Kimia Farma Tbk, Cengkareng',
                        'timestamp' => '10 Nov 2026 - 08:15 WIB',
                        'description' => 'Serah terima muatan dari pengirim kepada driver BSP.',
                        'isCompleted' => true,
                        'isCurrent' => false
                    ],
                    [
                        'status' => 'ESTIMASI TIBA DI TUJUAN',
                        'location' => 'Gudang Farmasi RSUP Dr. Sardjito, Sleman, D.I. Yogyakarta',
                        'timestamp' => '10 Nov 2026 - 20:30 WIB (Estimasi)',
                        'description' => 'Penerimaan oleh tim logistik RSUP Dr. Sardjito dan penandatanganan Bukti Serah Terima (POD).',
                        'isCompleted' => false,
                        'isCurrent' => false
                    ]
                ]
            ],
            [
                'resi' => 'BSP-2026-8902',
                'sender' => 'PT Indofood CBP Sukses Makmur',
                'sender_address' => 'Kawasan Industri Jababeka Blok C No. 12, Cikarang',
                'sender_phone' => '+62 21-8934500',
                'receiver' => 'Distribution Hub Semarang',
                'receiver_address' => 'Kawasan Industri Candi Blok XI No. 8, Semarang',
                'receiver_phone' => '+62 24-7619022',
                'origin' => 'Cikarang',
                'destination' => 'Semarang',
                'fleet' => 'Hino Wingbox 30ft',
                'fleet_plate' => 'B 9441 KXT',
                'driver' => 'Hendra Gunawan',
                'driver_phone' => '+62 813-7761-2309',
                'service_type' => 'FTL Consumer Goods FMCG',
                'weight_kg' => 12500.00,
                'status' => 'SORTING',
                'status_label' => 'Sorting Hub Cirebon',
                'eta' => 'Besok, 06:00 WIB',
                'progress' => 45,
                'created_at' => Carbon::parse('2026-11-10 07:00:00'),
                'notes' => '1.200 karton produk mi instan. Segel kontainer No: SG-8902-BSP.',
                'checkpoints' => [
                    [
                        'status' => 'TIBA DI TRANSIT HUB',
                        'location' => 'Hub Distribusi Wilayah III Cirebon',
                        'timestamp' => '10 Nov 2026 - 13:15 WIB',
                        'description' => 'Pengecekan segel kontainer dan kartu jalan driver.',
                        'isCompleted' => true,
                        'isCurrent' => true
                    ],
                    [
                        'status' => 'DALAM PERJALANAN',
                        'location' => 'Ruas Tol Palimanan KM 188',
                        'timestamp' => '10 Nov 2026 - 10:30 WIB',
                        'description' => 'Armada bergerak normal kecepatan rata-rata 70 km/jam.',
                        'isCompleted' => true,
                        'isCurrent' => false
                    ]
                ]
            ],
            [
                'resi' => 'BSP-2026-8898',
                'sender' => 'PT Astra Otoparts Tbk',
                'sender_address' => 'Jl. Pegangsaan Dua, Kelapa Gading, Jakarta Utara',
                'sender_phone' => '+62 21-4603550',
                'receiver' => 'PT Denso Indonesia Plant 2',
                'receiver_address' => 'Kawasan Industri MM2100 Blok DD-1, Cikarang',
                'receiver_phone' => '+62 21-8980111',
                'origin' => 'Tangerang',
                'destination' => 'Bekasi',
                'fleet' => 'Isuzu Elf CDD Box',
                'fleet_plate' => 'B 9012 BCF',
                'driver' => 'Dedi Kusuma',
                'driver_phone' => '+62 852-1190-4433',
                'service_type' => 'Just-in-Time Automotive Logistics',
                'weight_kg' => 2800.00,
                'status' => 'DELIVERED',
                'status_label' => 'Terkirim / Diterima',
                'eta' => 'Selesai (POD Signed)',
                'progress' => 100,
                'created_at' => Carbon::parse('2026-11-09 08:00:00'),
                'notes' => 'Komponen OEM Filter & Busi. POD telah diarsip fisik & digital.',
                'checkpoints' => [
                    [
                        'status' => 'SELESAI DISERAHKAN (DELIVERED)',
                        'location' => 'Inbound Warehouse PT Denso Plant 2, Bekasi',
                        'timestamp' => '10 Nov 2026 - 11:30 WIB',
                        'description' => 'Barang diterima lengkap tanpa cacat. Penerima: Agus Subekti (QC Inbound).',
                        'isCompleted' => true,
                        'isCurrent' => true
                    ]
                ]
            ],
            [
                'resi' => 'BSP-2026-8905',
                'sender' => 'PT Mayora Indah Tbk',
                'sender_address' => 'Jl. Tomang Raya, Jakarta Barat',
                'sender_phone' => '+62 21-5655320',
                'receiver' => 'Gudang Makmur Jaya Denpasar',
                'receiver_address' => 'Jl. Gatot Subroto Barat, Denpasar, Bali',
                'receiver_phone' => '+62 361-428900',
                'origin' => 'Surabaya',
                'destination' => 'Denpasar',
                'fleet' => 'Trailer 40ft Flatbed Box',
                'fleet_plate' => 'DK 8812 AB',
                'driver' => 'I Wayan Kertayasa',
                'driver_phone' => '+62 819-3301-9876',
                'service_type' => 'Inter-island Long Haul Cargo',
                'weight_kg' => 22000.00,
                'status' => 'IN_TRANSIT',
                'status_label' => 'Penyeberangan Ketapang-Gilimanuk',
                'eta' => 'Besok, 12:00 WITA',
                'progress' => 60,
                'created_at' => Carbon::parse('2026-11-10 04:30:00'),
                'notes' => 'Biskuit dan minuman kemasan botol siap distribusi ritel Bali.',
                'checkpoints' => [
                    [
                        'status' => 'ANTRE KAPAL FERRY',
                        'location' => 'Pelabuhan Penyeberangan Ketapang, Banyuwangi',
                        'timestamp' => '10 Nov 2026 - 14:10 WIB',
                        'description' => 'Tiket kapal penyeberangan KMP Portlink telah divalidasi.',
                        'isCompleted' => true,
                        'isCurrent' => true
                    ]
                ]
            ],
            [
                'resi' => 'BSP-2026-8909',
                'sender' => 'CV Citra Tekstil Prima',
                'sender_address' => 'Cimahi Selatan, Bandung',
                'sender_phone' => '+62 22-6650911',
                'receiver' => 'Sentra Garment Nusantara',
                'receiver_address' => 'Pasar Kliwon, Solo',
                'receiver_phone' => '+62 271-645012',
                'origin' => 'Bandung',
                'destination' => 'Solo',
                'fleet' => 'Mitsubishi Colt Diesel CDE',
                'fleet_plate' => 'D 8122 YZ',
                'driver' => 'Asep Ridwan',
                'driver_phone' => '+62 821-1904-8832',
                'service_type' => 'Kargo Tekstil & Bahan Baku',
                'weight_kg' => 1750.00,
                'status' => 'LOADING',
                'status_label' => 'Proses Muat Barang',
                'eta' => 'Besok, 20:00 WIB',
                'progress' => 15,
                'created_at' => Carbon::parse('2026-11-10 13:20:00'),
                'notes' => 'Kain katun rayon gulungan ekspor.',
                'checkpoints' => [
                    [
                        'status' => 'PROSES MUAT BARANG',
                        'location' => 'Loading Dock CV Citra Tekstil Prima, Bandung',
                        'timestamp' => '10 Nov 2026 - 14:00 WIB',
                        'description' => 'Pengemudi mengawasi penataan gulungan kain di dalam bak truk.',
                        'isCompleted' => true,
                        'isCurrent' => true
                    ]
                ]
            ]
        ];

        foreach ($featured as $item) {
            Shipment::updateOrCreate(['resi' => $item['resi']], $item);
        }

        // 2. Generate ~84 historical shipments spanning the past 12 months (Dec 2025 - Oct 2026)
        // 7 shipments per month = 84 shipments
        $startDate = Carbon::parse('2025-11-15');

        for ($monthOffset = 0; $monthOffset <= 11; $monthOffset++) {
            $monthDate = $startDate->copy()->addMonths($monthOffset);
            $yearStr = $monthDate->format('Y');
            $monthNum = $monthDate->format('m');
            $monthName = $monthDate->translatedFormat('F');

            for ($i = 1; $i <= 7; $i++) {
                $day = min(28, 2 + ($i * 3));
                $shipmentDate = Carbon::create($monthDate->year, $monthDate->month, $day, rand(6, 11), rand(10, 50));
                $resiNumber = sprintf('BSP-%s-%s%02d', $yearStr, $monthNum, $i);

                $senderIdx = ($monthOffset + $i) % count($companies);
                $receiverIdx = ($monthOffset + $i + 3) % count($receivers);
                $fleetIdx = ($monthOffset + $i) % count($fleets);
                $driverIdx = ($monthOffset + $i) % count($drivers);
                $serviceIdx = ($monthOffset + $i) % count($services);

                $sender = $companies[$senderIdx];
                $receiver = $receivers[$receiverIdx];
                $fleet = $fleets[$fleetIdx];
                $driver = $drivers[$driverIdx];
                $service = $services[$serviceIdx];

                $deliveryTime = $shipmentDate->copy()->addHours(rand(18, 40));
                $weight = rand(1500, 24000);

                $historyCheckpoints = [
                    [
                        'status' => 'SELESAI DISERAHKAN (DELIVERED)',
                        'location' => sprintf('Gudang Penerima %s (%s)', $receiver['name'], $receiver['city']),
                        'timestamp' => $deliveryTime->format('d M Y - H:i') . ' WIB',
                        'description' => sprintf('Muatan telah diterima dengan baik. POD resmi telah ditandatangani oleh staf penerima di %s.', $receiver['city']),
                        'isCompleted' => true,
                        'isCurrent' => true
                    ],
                    [
                        'status' => 'TIBA DI KOTA TUJUAN',
                        'location' => sprintf('Gerbang Masuk Kota / Sorting Hub %s', $receiver['city']),
                        'timestamp' => $deliveryTime->copy()->subHours(rand(3, 6))->format('d M Y - H:i') . ' WIB',
                        'description' => 'Armada tiba di area distribusi tujuan dan bersiap bongkar muatan.',
                        'isCompleted' => true,
                        'isCurrent' => false
                    ],
                    [
                        'status' => 'DALAM PERJALANAN (TRANSIT)',
                        'location' => 'Jalur Tol Utama / Koridor Logistik Antar Kota',
                        'timestamp' => $shipmentDate->copy()->addHours(rand(6, 12))->format('d M Y - H:i') . ' WIB',
                        'description' => sprintf('Armada %s melintasi checkpoint perjalanan dengan stabil.', $fleet['plate']),
                        'isCompleted' => true,
                        'isCurrent' => false
                    ],
                    [
                        'status' => 'BERANGKAT DARI HUB ASAL',
                        'location' => sprintf('Pusat Logistik Marka BSP %s', $sender['city']),
                        'timestamp' => $shipmentDate->copy()->addHours(2)->format('d M Y - H:i') . ' WIB',
                        'description' => sprintf('Pemeriksaan muatan selesai. Surat jalan diterbitkan untuk supir %s.', $driver['name']),
                        'isCompleted' => true,
                        'isCurrent' => false
                    ],
                    [
                        'status' => 'PENJEMPUTAN BARANG (PICKED UP)',
                        'location' => sprintf('Pabrik / Fasilitas %s, %s', $sender['name'], $sender['city']),
                        'timestamp' => $shipmentDate->format('d M Y - H:i') . ' WIB',
                        'description' => sprintf('Serah terima muatan seberat %s Kg ke armada %s.', number_format($weight), $fleet['type']),
                        'isCompleted' => true,
                        'isCurrent' => false
                    ]
                ];

                Shipment::updateOrCreate(
                    ['resi' => $resiNumber],
                    [
                        'resi' => $resiNumber,
                        'sender' => $sender['name'],
                        'sender_address' => sprintf('Kawasan Industri %s', $sender['city']),
                        'sender_phone' => $sender['phone'],
                        'receiver' => $receiver['name'],
                        'receiver_address' => sprintf('Pusat Distribusi %s', $receiver['city']),
                        'receiver_phone' => $receiver['phone'],
                        'origin' => $sender['city'],
                        'destination' => $receiver['city'],
                        'fleet' => $fleet['type'],
                        'fleet_plate' => $fleet['plate'],
                        'driver' => $driver['name'],
                        'driver_phone' => $driver['phone'],
                        'service_type' => $service,
                        'weight_kg' => $weight,
                        'status' => 'DELIVERED',
                        'status_label' => 'Terkirim / Selesai',
                        'eta' => 'Tepat Waktu (On-Time)',
                        'progress' => 100,
                        'notes' => sprintf('Surat jalan periode %s %s. POD terverifikasi.', $monthName, $yearStr),
                        'checkpoints' => $historyCheckpoints,
                        'created_at' => $shipmentDate,
                        'updated_at' => $deliveryTime
                    ]
                );
            }
        }
    }
}
