<?php

namespace App\Support;

class AbnormalEventCatalog
{
    public const ACK_SLA_MINUTES = 15;
    public const INTERVENTION_SLA_MINUTES = 60;

    /**
     * 10 Skenario Abnormalitas Operasional Baku + 2 Skenario Rantai Dingin
     */
    public const EVENTS = [
        'LATE_DEPARTURE' => [
            'code' => 'LATE_DEPARTURE',
            'severity' => 'MEDIUM',
            'title' => 'Keterlambatan Keberangkatan',
            'description' => 'Armada belum berangkat melebihi toleransi jadwal keberangkatan terencana.',
            'category' => 'LOGISTICS_GENERAL',
        ],
        'VEHICLE_BREAKDOWN' => [
            'code' => 'VEHICLE_BREAKDOWN',
            'severity' => 'CRITICAL',
            'title' => 'Kerusakan Kendaraan di Jalan',
            'description' => 'Kendaraan mengalami kendala mesin/ban/kelistrikan yang menghentikan perjalanan.',
            'category' => 'FLEET',
        ],
        'QUANTITY_MISMATCH' => [
            'code' => 'QUANTITY_MISMATCH',
            'severity' => 'HIGH',
            'title' => 'Selisih Kuantitas Muatan',
            'description' => 'Perbedaan jumlah fisik barang saat muat atau bongkar dibanding dokumen sumber.',
            'category' => 'CARGO',
        ],
        'ORIGIN_DETENTION' => [
            'code' => 'ORIGIN_DETENTION',
            'severity' => 'MEDIUM',
            'title' => 'Antrean / Hambatan di Asal (Origin Detention)',
            'description' => 'Waktu tunggu gate-in ke loading melebihi batas standar terminal/depo/gudang asal.',
            'category' => 'YARD_DOCK',
        ],
        'DEST_DETENTION' => [
            'code' => 'DEST_DETENTION',
            'severity' => 'MEDIUM',
            'title' => 'Antrean / Hambatan di Tujuan (Dest Detention)',
            'description' => 'Waktu tunggu gate-in ke unloading melebihi batas standar gudang/toko tujuan.',
            'category' => 'YARD_DOCK',
        ],
        'ROUTE_DEVIATION' => [
            'code' => 'ROUTE_DEVIATION',
            'severity' => 'HIGH',
            'title' => 'Deviasi Rute Geofence',
            'description' => 'Armada keluar dari koridor geofence rute perjalanan terencana.',
            'category' => 'TRANSIT_SECURITY',
        ],
        'LONG_STOP_IDLE' => [
            'code' => 'LONG_STOP_IDLE',
            'severity' => 'HIGH',
            'title' => 'Berhenti Lama Tanpa Izin (Idle Transit)',
            'description' => 'Armada terdeteksi berhenti di luar titik henti terjadwal > 30 menit.',
            'category' => 'TRANSIT_SECURITY',
        ],
        'CARGO_DAMAGE_LOSS' => [
            'code' => 'CARGO_DAMAGE_LOSS',
            'severity' => 'CRITICAL',
            'title' => 'Kerusakan atau Kehilangan Fisik Muatan',
            'description' => 'Terjadi kerusakan kemasan, tumpahan, pecah, atau indikasi kehilangan muatan.',
            'category' => 'CARGO',
        ],
        'DELIVERY_FAILED' => [
            'code' => 'DELIVERY_FAILED',
            'severity' => 'HIGH',
            'title' => 'Kegagalan Pengantaran (Failed Delivery)',
            'description' => 'Penerima tutup, alamat tidak valid, atau penolakan penerimaan barang di tujuan.',
            'category' => 'LAST_MILE',
        ],
        'SOP_VIOLATION' => [
            'code' => 'SOP_VIOLATION',
            'severity' => 'MEDIUM',
            'title' => 'Pelanggaran SOP Keselamatan & Kelayakan',
            'description' => 'Pelanggaran protokol APD, pra-keberangkatan, atau ketidaksesuaian segel/dokumen.',
            'category' => 'GOVERNANCE',
        ],
        // 2 Khusus Cold Chain
        'TEMP_EXCURSION' => [
            'code' => 'TEMP_EXCURSION',
            'severity' => 'CRITICAL',
            'title' => 'Penyimpangan Suhu (Temperature Excursion)',
            'description' => 'Suhu ruang reefer melampaui batas ambang kritis rezim suhu produk.',
            'category' => 'COLD_CHAIN',
        ],
        'DOOR_OPEN_ALERT' => [
            'code' => 'DOOR_OPEN_ALERT',
            'severity' => 'HIGH',
            'title' => 'Pintu Kargo Terbuka saat Perjalanan',
            'description' => 'Sensor pintu reefer mendeteksi pintu dibuka saat kendaraan dalam status bergerak.',
            'category' => 'COLD_CHAIN',
        ],
        'DOCK_THERMAL_SHOCK' => [
            'code' => 'DOCK_THERMAL_SHOCK',
            'severity' => 'HIGH',
            'title' => 'Dock Thermal Shock (> 20 Menit)',
            'description' => 'Muatan terpapar suhu ambien saat transfer antar armada melebihi toleransi 20 menit.',
            'category' => 'COLD_CHAIN',
        ],
        'THERMAL_BUDGET_BREACHED' => [
            'code' => 'THERMAL_BUDGET_BREACHED',
            'severity' => 'CRITICAL',
            'title' => 'Thermal Excursion Budget Terlampaui',
            'description' => 'Batas kumulatif menit deviasi suhu atau degree-minutes terlampaui sehingga muatan otomatis dikarantina.',
            'category' => 'COLD_CHAIN',
        ],
        'PRODUCT_RECALL' => [
            'code' => 'PRODUCT_RECALL',
            'severity' => 'CRITICAL',
            'title' => 'Penarikan Produk / Batch Recall',
            'description' => 'Batch lot kargo terkena instruksi penarikan / karantina serentak (Product Recall Campaign).',
            'category' => 'COLD_CHAIN',
        ],
    ];

    public static function all(): array
    {
        return array_values(self::EVENTS);
    }

    public static function get(string $code): ?array
    {
        return self::EVENTS[strtoupper($code)] ?? null;
    }

    public static function isValid(string $code): bool
    {
        return isset(self::EVENTS[strtoupper($code)]);
    }

    public static function defaultSeverity(string $code): string
    {
        return self::EVENTS[strtoupper($code)]['severity'] ?? 'MEDIUM';
    }
}
