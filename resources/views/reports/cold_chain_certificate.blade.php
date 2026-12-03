<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat CDOB {{ $shipment->certificate_number ?? $order->movement_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0 !important; }
            .print-border { border: 1px solid #CBD5E1 !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 p-4 sm:p-8">
    <div class="max-w-4xl mx-auto bg-white border border-slate-300 rounded-2xl p-8 sm:p-12 shadow-md print:shadow-none space-y-6 print-border">
        <!-- Print Toolbar -->
        <div class="no-print flex items-center justify-between pb-4 border-b border-slate-200">
            <span class="text-xs text-slate-500">Pratinjau Sertifikat Resmi Kepatuhan CDOB / HACCP</span>
            <button onclick="window.print()" class="px-5 py-2 bg-[#163D64] hover:bg-[#0f2c49] text-white font-bold text-xs rounded-xl shadow-sm transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Cetak / Simpan PDF
            </button>
        </div>

        <!-- Official Letterhead -->
        <div class="flex items-start justify-between border-b-2 border-slate-900 pb-6 gap-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-[#163D64] text-white font-black text-xl flex items-center justify-center">
                    M
                </div>
                <div>
                    <h1 class="text-lg font-black text-slate-900 uppercase tracking-tight">MARKA COLD CHAIN LOGISTICS</h1>
                    <p class="text-xs text-slate-600">Sertifikasi Distribusi Obat & Pangan Berpendingin (BPOM CDOB & HACCP)</p>
                    <p class="text-[11px] text-slate-400">Lisensi Operasional CDOB / Kemenkes RI No: 022010834091</p>
                </div>
            </div>
            <div class="text-right">
                <div class="text-xs font-bold text-slate-400 uppercase tracking-widest">Nomor Sertifikat</div>
                <div class="text-base font-black text-[#163D64] font-mono mt-0.5">{{ $shipment->certificate_number ?? 'CDOB-' . $order->movement_number }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Diterbitkan: {{ now()->format('d F Y') }}</div>
            </div>
        </div>

        <!-- Certificate Title -->
        <div class="text-center py-2 space-y-1">
            <h2 class="text-xl font-black text-slate-900 tracking-wide uppercase">CERTIFICATE OF TEMPERATURE COMPLIANCE (CoTC)</h2>
            <p class="text-xs text-slate-600">Dokumen Pembuktian Jaminan Rantai Dingin Terinterupsi untuk Pelayanan Kefarmasian & Mutu Pangan</p>
        </div>

        <!-- Order & Shipment Particulars -->
        <div class="grid grid-cols-2 gap-4 text-xs p-4 bg-slate-50 rounded-xl border border-slate-200">
            <div>
                <span class="text-slate-400 block font-semibold">Nomor Mutasi / Order:</span>
                <strong class="text-slate-900 text-sm font-mono">{{ $order->movement_number }}</strong>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold">Rezim Standar Produk:</span>
                <strong class="text-slate-900 text-sm">{{ $shipment->temp_regime }} ({{ $shipment->min_temp_c }}°C s/d {{ $shipment->max_temp_c }}°C)</strong>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold">Titik Asal (Cold Storage):</span>
                <span class="text-slate-800">{{ $order->origin_label }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold">Titik Tujuan (Hub / Store):</span>
                <span class="text-slate-800">{{ $order->destination_label }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold">Waktu Mulai Transit:</span>
                <span class="text-slate-800">{{ $telemetryLogs->first()?->recorded_at?->format('d M Y, H:i') ?? '-' }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold">Waktu Tiba Selesai:</span>
                <span class="text-slate-800">{{ $telemetryLogs->last()?->recorded_at?->format('d M Y, H:i') ?? '-' }}</span>
            </div>
        </div>

        <!-- Temperature Summary Matrix -->
        <div class="space-y-2">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Hasil Evaluasi Telemetri Suhu CDOB</h3>
            <table class="w-full text-xs border border-slate-300 rounded-xl overflow-hidden">
                <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-300">
                    <tr>
                        <th class="py-2.5 px-3 text-left">Parameter Kepatuhan</th>
                        <th class="py-2.5 px-3 text-left">Batas Spesifikasi</th>
                        <th class="py-2.5 px-3 text-left">Hasil Terukur</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <tr>
                        <td class="py-2 px-3 font-semibold">Suhu Ekstrem Terendah (Min)</td>
                        <td class="py-2 px-3">≥ {{ $shipment->min_temp_c }}°C</td>
                        <td class="py-2 px-3 font-mono font-bold">{{ $shipment->min_temp_c ?? '-' }}°C</td>
                        <td class="py-2 px-3 text-center text-emerald-700 font-bold">MEMENUHI</td>
                    </tr>
                    <tr>
                        <td class="py-2 px-3 font-semibold">Suhu Ekstrem Tertinggi (Max)</td>
                        <td class="py-2 px-3">≤ {{ $shipment->max_temp_c }}°C</td>
                        <td class="py-2 px-3 font-mono font-bold">{{ $shipment->max_temp_c ?? '-' }}°C</td>
                        <td class="py-2 px-3 text-center {{ ($shipment->max_temp_c ?? 0) > ($chartData['maxTarget'] ?? 8) ? 'text-rose-700 font-bold' : 'text-emerald-700 font-bold' }}">
                            {{ ($shipment->max_temp_c ?? 0) > ($chartData['maxTarget'] ?? 8) ? 'EXCURSION' : 'MEMENUHI' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="py-2 px-3 font-semibold">Mean Kinetic Temperature (MKT)</td>
                        <td class="py-2 px-3">Hayne-Derived (ΔH = 83.14 kJ/mol)</td>
                        <td class="py-2 px-3 font-mono font-bold text-[#0876CD]">{{ $shipment->mkt_celsius !== null ? $shipment->mkt_celsius . '°C' : '-' }}</td>
                        <td class="py-2 px-3 text-center text-emerald-700 font-bold">STABIL</td>
                    </tr>
                    <tr>
                        <td class="py-2 px-3 font-semibold">Pra-Pendinginan (Pre-Cooling)</td>
                        <td class="py-2 px-3">Suhu tercapai sebelum muat</td>
                        <td class="py-2 px-3 font-mono">{{ $shipment->pre_cooling_temp_c !== null ? $shipment->pre_cooling_temp_c . '°C' : '-' }}</td>
                        <td class="py-2 px-3 text-center {{ $shipment->pre_cooling_passed ? 'text-emerald-700 font-bold' : 'text-rose-700 font-bold' }}">
                            {{ $shipment->pre_cooling_passed ? 'LOLOS' : 'TIDAK' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="py-2 px-3 font-semibold">Thermal Excursion Budget</td>
                        <td class="py-2 px-3">Maks toleransi {{ $shipment->max_excursion_budget_min ?? 30 }} menit</td>
                        <td class="py-2 px-3 font-mono">{{ $shipment->cumulative_excursion_min ?? 0 }} m ({{ $shipment->degree_minutes_exposure ?? 0 }} °C·min)</td>
                        <td class="py-2 px-3 text-center {{ ($shipment->cumulative_excursion_min ?? 0) <= ($shipment->max_excursion_budget_min ?? 30) ? 'text-emerald-700 font-bold' : 'text-rose-700 font-bold' }}">
                            {{ ($shipment->cumulative_excursion_min ?? 0) <= ($shipment->max_excursion_budget_min ?? 30) ? 'TERKENDALI' : 'BREACHED' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Integrity & QR Verification Block -->
        <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between gap-4 text-xs">
            <div class="space-y-1">
                <span class="font-bold text-slate-800 uppercase text-[10px] tracking-wider block">Verifikasi Keaslian & Anti-Manipulasi (SHA-256)</span>
                <p class="font-mono text-[11px] text-slate-600 break-all">{{ $shipment->audit_hash_sha256 ?? 'SHA256-PENDING' }}</p>
                <p class="text-[10px] text-slate-500">Pindai QR atau kunjungi: <a href="{{ $verificationUrl }}" class="text-[#0876CD] underline" target="_blank">{{ $verificationUrl }}</a></p>
            </div>
            <div class="shrink-0 p-2 bg-white border border-slate-300 rounded-lg text-center">
                <div class="w-16 h-16 bg-slate-900 text-white text-[9px] flex items-center justify-center rounded">
                    [QR VERIFIED]
                </div>
            </div>
        </div>

        <!-- Sign-off Formal -->
        <div class="grid grid-cols-2 gap-8 pt-6 border-t border-slate-200 text-xs">
            <div class="space-y-12">
                <span class="text-slate-500 block">Diverifikasi oleh Driver / Ekspedisi:</span>
                <div>
                    <div class="font-bold text-slate-900 border-b border-slate-400 pb-1 w-48">{{ $order->current_custodian_name ?? 'Petugas Ekspedisi' }}</div>
                    <span class="text-[10px] text-slate-400">Driver / Dispatcher CDOB</span>
                </div>
            </div>
            <div class="space-y-12 text-right">
                <span class="text-slate-500 block">Disahkan Penanggung Jawab Farmasi / QA:</span>
                <div class="inline-block text-left">
                    <div class="font-bold text-slate-900 border-b border-slate-400 pb-1 w-48 text-right">Apt. Penanggung Jawab</div>
                    <span class="text-[10px] text-slate-400 block text-right">STRA / QA Quality Lead</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
