<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat Suhu Rantai Dingin · {{ $shipment->certificate_number ?? $order->movement_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen pb-16">
    <!-- Top Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 py-3.5 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-[#163D64] flex items-center justify-center text-white font-black text-sm">
                    M
                </span>
                <div>
                    <div class="text-xs font-extrabold uppercase tracking-widest text-[#163D64]">Cold Chain Audit Portal</div>
                    <div class="text-[11px] text-slate-500">Standar BPOM CDOB & HACCP Codex Alimentarius</div>
                </div>
            </div>
            <div>
                <a href="{{ route('cold-audit.certificate', $shipment->public_audit_token) }}" target="_blank"
                   class="px-4 py-2 bg-[#163D64] hover:bg-[#0f2c49] text-white font-bold text-xs rounded-xl shadow-sm transition inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak Sertifikat CDOB
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 mt-6 space-y-6">
        <!-- Integrity Verification Banner -->
        <div class="rounded-2xl p-4 border flex flex-wrap items-center justify-between gap-3 shadow-xs {{ $isIntegrityValid ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-300 text-rose-900' }}">
            <div class="flex items-center gap-3">
                @if($isIntegrityValid)
                    <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xs font-black uppercase tracking-wider text-emerald-800">Integritas Data Terverifikasi (SHA-256)</div>
                        <div class="text-xs text-emerald-700 mt-0.5">
                            Catatan telemetri valid dan tidak mengalami manipulasi sejak sertifikat diterbitkan.
                            <span class="font-mono text-[11px] ml-1 bg-emerald-100/80 px-2 py-0.5 rounded border border-emerald-300">
                                {{ substr($shipment->audit_hash_sha256, 0, 16) }}...{{ substr($shipment->audit_hash_sha256, -8) }}
                            </span>
                        </div>
                    </div>
                @else
                    <div class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xs font-black uppercase tracking-wider text-rose-800">Peringatan: Verifikasi Integritas Gagal</div>
                        <div class="text-xs text-rose-700 mt-0.5">Sidik jari SHA-256 tidak cocok dengan telemetri aktual. Data mungkin telah diubah setelah penerbitan sertifikat.</div>
                    </div>
                @endif
            </div>
            <div class="text-[11px] text-slate-500">
                Berlaku hingga: <strong>{{ $shipment->public_audit_expires_at ? $shipment->public_audit_expires_at->format('d M Y') : '-' }}</strong>
            </div>
        </div>

        <!-- Shipment Overview Card -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-widest text-[#0876CD]">Sertifikat Kepatuhan Suhu</span>
                    <h1 class="text-2xl font-black text-slate-900 mt-0.5">
                        {{ $shipment->certificate_number ?? $order->movement_number }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">
                        No. Order: <strong>{{ $order->movement_number }}</strong> · Profil: <strong>{{ $order->profile->name ?? 'Cold Chain Transfer' }}</strong>
                    </p>
                </div>
                <div class="text-right">
                    <span class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider border {{ $shipment->release_decision === 'SAFE_TO_RELEASE' ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : ($shipment->release_decision === 'HOLD_FOR_QC' ? 'bg-amber-100 text-amber-800 border-amber-300' : 'bg-rose-100 text-rose-800 border-rose-300') }}">
                        Keputusan QC: {{ $shipment->release_decision ?? 'SAFE_TO_RELEASE' }}
                    </span>
                    <div class="text-[11px] text-slate-400 mt-1">Rezim: <strong class="text-slate-700">{{ $shipment->temp_regime }}</strong> ({{ $shipment->min_temp_c }}°C s/d {{ $shipment->max_temp_c }}°C)</div>
                </div>
            </div>

            <!-- Route & Kustodi -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <div class="p-3 bg-slate-50 border border-slate-100 rounded-xl">
                    <span class="text-slate-400 font-semibold block text-[10px] uppercase">Titik Muat (Origin)</span>
                    <strong class="text-slate-800 text-sm mt-0.5 block">{{ $order->origin_label }}</strong>
                </div>
                <div class="p-3 bg-slate-50 border border-slate-100 rounded-xl">
                    <span class="text-slate-400 font-semibold block text-[10px] uppercase">Titik Bongkar (Destination)</span>
                    <strong class="text-slate-800 text-sm mt-0.5 block">{{ $order->destination_label }}</strong>
                </div>
                <div class="p-3 bg-slate-50 border border-slate-100 rounded-xl">
                    <span class="text-slate-400 font-semibold block text-[10px] uppercase">Penerima Resmi</span>
                    <strong class="text-slate-800 text-sm mt-0.5 block">{{ $order->recipient_name ?? 'Store PIC' }}</strong>
                </div>
            </div>
        </div>

        <!-- 4 Metrik Suhu Kunci -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
                <span class="text-[11px] font-bold text-slate-400 uppercase">Suhu Terendah (Min)</span>
                <div class="text-2xl font-black text-[#163D64] mt-1">{{ $shipment->min_temp_c ?? '-' }}°C</div>
                <span class="text-[10px] text-slate-400">Selama transit</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
                <span class="text-[11px] font-bold text-slate-400 uppercase">Suhu Tertinggi (Max)</span>
                <div class="text-2xl font-black {{ ($shipment->max_temp_c ?? 0) > ($chartData['maxTarget'] ?? 8) ? 'text-rose-700' : 'text-slate-800' }} mt-1">{{ $shipment->max_temp_c ?? '-' }}°C</div>
                <span class="text-[10px] text-slate-400">Ambang: {{ $shipment->max_temp_c }}°C</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
                <span class="text-[11px] font-bold text-slate-400 uppercase">MKT (Hayne-Derived)</span>
                <div class="text-2xl font-black text-[#0876CD] mt-1">{{ $shipment->mkt_celsius !== null ? $shipment->mkt_celsius . '°C' : '-' }}</div>
                <span class="text-[10px] text-slate-400">Mean Kinetic Temp</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
                <span class="text-[11px] font-bold text-slate-400 uppercase">Thermal Risk Score</span>
                <div class="text-2xl font-black {{ ($shipment->thermal_risk_score ?? 0) >= 70 ? 'text-rose-700' : (($shipment->thermal_risk_score ?? 0) >= 30 ? 'text-amber-600' : 'text-emerald-700') }} mt-1">
                    {{ $shipment->thermal_risk_score ?? 0 }}<span class="text-xs font-normal text-slate-400">/100</span>
                </div>
                <span class="text-[10px] text-slate-400">Formula HACCP</span>
            </div>
        </div>

        <!-- Kurva Suhu Telemetri Visual (SVG Statis) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Kurva Suhu Telemetri Kontinu</h2>
                    <p class="text-xs text-slate-500">Pita hijau mengindikasikan batas suhu aman standar produk ({{ $chartData['minTarget'] }}°C s/d {{ $chartData['maxTarget'] }}°C)</p>
                </div>
                <div class="flex items-center gap-3 text-xs">
                    <span class="flex items-center gap-1.5 text-slate-600">
                        <span class="w-3 h-3 rounded bg-emerald-100 border border-emerald-300"></span> Zona Aman
                    </span>
                    <span class="flex items-center gap-1.5 text-slate-600">
                        <span class="w-3 h-0.5 bg-[#0876CD]"></span> Pembacaan Suhu
                    </span>
                    <span class="flex items-center gap-1.5 text-slate-600">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span> Excursion
                    </span>
                </div>
            </div>

            @if(!$chartData['hasData'])
                <div class="py-12 text-center text-xs text-slate-400">
                    Belum ada data telemetri suhu yang tercatat untuk pengiriman ini.
                </div>
            @else
                <div class="w-full overflow-x-auto">
                    <svg viewBox="0 0 {{ $chartData['width'] }} {{ $chartData['height'] }}" class="w-full h-52">
                        <!-- Background Grid Lines -->
                        <line x1="30" y1="30" x2="690" y2="30" stroke="#F1F5F9" stroke-width="1" />
                        <line x1="30" y1="100" x2="690" y2="100" stroke="#F1F5F9" stroke-width="1" />
                        <line x1="30" y1="170" x2="690" y2="170" stroke="#F1F5F9" stroke-width="1" />

                        <!-- Safe Band (Green) -->
                        @if($chartData['safeBand'])
                            <rect
                                x="{{ $chartData['safeBand']['x'] }}"
                                y="{{ $chartData['safeBand']['y'] }}"
                                width="{{ $chartData['safeBand']['width'] }}"
                                height="{{ $chartData['safeBand']['height'] }}"
                                fill="#ECFDF5"
                                stroke="#A7F3D0"
                                stroke-width="1"
                                rx="4"
                            />
                        @endif

                        <!-- Temperature Polyline -->
                        @if($chartData['polylinePoints'])
                            <polyline
                                fill="none"
                                stroke="#0876CD"
                                stroke-width="2.5"
                                points="{{ $chartData['polylinePoints'] }}"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        @endif

                        <!-- Points -->
                        @foreach($chartData['points'] as $pt)
                            <circle
                                cx="{{ $pt['x'] }}"
                                cy="{{ $pt['y'] }}"
                                r="{{ $pt['is_excursion'] ? '5' : '3.5' }}"
                                fill="{{ $pt['is_excursion'] ? '#E11D48' : '#0876CD' }}"
                                stroke="#FFFFFF"
                                stroke-width="1.5"
                            />
                        @endforeach
                    </svg>
                </div>
                <div class="flex items-center justify-between text-[11px] text-slate-400 px-2 pt-1 border-t border-slate-100">
                    <span>Awal Perjalanan: {{ $telemetryLogs->first()?->recorded_at?->format('d M Y, H:i') ?? '-' }}</span>
                    <span>Total Pembacaan: {{ $telemetryLogs->count() }} log sensor</span>
                    <span>Akhir Perjalanan: {{ $telemetryLogs->last()?->recorded_at?->format('d M Y, H:i') ?? '-' }}</span>
                </div>
            @endif
        </div>

        <!-- Verifikasi Kepatuhan Khusus CDOB -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-2">
                <span class="text-xs font-bold text-slate-700">1. Pra-Pendinginan (Pre-Cooling)</span>
                <div class="flex items-center gap-2 mt-1">
                    <span class="w-3 h-3 rounded-full {{ $shipment->pre_cooling_passed ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                    <span class="font-bold text-sm text-slate-900">{{ $shipment->pre_cooling_passed ? 'LOLOS (VERIFIED)' : 'TIDAK TERPENUHI' }}</span>
                </div>
                <p class="text-xs text-slate-500">Suhu awal: <strong>{{ $shipment->pre_cooling_temp_c !== null ? $shipment->pre_cooling_temp_c . '°C' : '-' }}</strong></p>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-2">
                <span class="text-xs font-bold text-slate-700">2. Integritas Segel & e-POD</span>
                <div class="flex items-center gap-2 mt-1">
                    <span class="w-3 h-3 rounded-full {{ $shipment->seal_intact ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    <span class="font-bold text-sm text-slate-900">{{ $shipment->seal_intact ? 'SEGEL UTUH' : 'SEGEL TERBUKA' }}</span>
                </div>
                <p class="text-xs text-slate-500">Suhu serah terima: <strong>{{ $shipment->delivery_temp_c !== null ? $shipment->delivery_temp_c . '°C' : '-' }}</strong></p>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-2">
                <span class="text-xs font-bold text-slate-700">3. Toleransi Excursion Budget</span>
                <div class="flex items-center gap-2 mt-1">
                    <span class="w-3 h-3 rounded-full {{ ($shipment->cumulative_excursion_min ?? 0) <= ($shipment->max_excursion_budget_min ?? 30) ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                    <span class="font-bold text-sm text-slate-900">{{ $shipment->cumulative_excursion_min ?? 0 }} / {{ $shipment->max_excursion_budget_min ?? 30 }} m</span>
                </div>
                <p class="text-xs text-slate-500">Degree-Minutes: <strong>{{ $shipment->degree_minutes_exposure ?? 0 }} °C·min</strong></p>
            </div>
        </div>

        <!-- Footer Audit Notice -->
        <footer class="text-center text-xs text-slate-400 py-6 space-y-1">
            <p>Dokumen digital ini di-generate secara otomatis oleh Sistem Operasi Marka Logistik CDOB Rantai Dingin.</p>
            <p class="font-mono text-[10px]">SHA-256 Digest: {{ $shipment->audit_hash_sha256 ?? '-' }}</p>
        </footer>
    </main>
</body>
</html>
