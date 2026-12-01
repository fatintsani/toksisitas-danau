<x-app-layout>
    <x-slot name="title">{{ $device->name }} ({{ $device->device_code }}) — Telemetri Sensor Real-Time</x-slot>

    @php
    $formatMetric = function ($value, $decimals = 1, $suffix = '') {
    if ($value === null) {
    return '--';
    }
    $formatted = number_format((float) $value, $decimals);
    $formatted = rtrim(rtrim($formatted, '0'), '.');
    return $formatted . $suffix;
    };

    $chartPeriod = $chartPeriod ?? '1h';
    $latestChartPoint = $latestLama ?? $chartLama->last();
    $latestSync = $latestChartPoint?->reading_time?->format('d M Y H:i') ?? '--';
    $rowCount = $combinedReadings->total();
    $pageFirstItem = $combinedReadings->firstItem() ?? 0;
    $pageLastItem = $combinedReadings->lastItem() ?? 0;

    $resolveRiskTone = function ($risk) {
    if ($risk === null) {
    return [
    'label' => __('ui.risk_not_assessed'),
    'class' => 'bg-slate-100 text-slate-700 border border-slate-200',
    'score' => '--',
    ];
    }

    $score = number_format((float) $risk * 100, 0) . '%';

    if ($risk >= 0.7) {
    return [
    'label' => __('ui.risk_critical'),
    'class' => 'bg-red-50 text-red-700 border border-red-200',
    'score' => $score,
    ];
    }

    if ($risk >= 0.35) {
    return [
    'label' => __('ui.risk_warning'),
    'class' => 'bg-amber-50 text-amber-700 border border-amber-200',
    'score' => $score,
    ];
    }

    return [
    'label' => __('ui.risk_optimal'),
    'class' => 'bg-[#ECFDF5] text-[#059669] border border-[#A7F3D0]',
    'score' => $score,
    ];
    };

    $deviceWqi = \App\Services\WaterQualityCalculator::evaluate($latestChartPoint ?? null);
    @endphp

    <style>
        .device-page {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: #111827;
        }

        /* ── Alert Panel ── */
        .device-alert-panel {
            background: #FFF5F5;
            border: 1px solid #FECDD3;
            border-radius: 20px;
            padding: 1.15rem 1.4rem;
            margin-bottom: 1.5rem;
        }

        /* ── Trend Monitor Hero ── */
        .trend-hero {
            background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 55%, #1D4ED8 100%);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 28px;
            padding: 1.85rem 2rem;
            position: relative;
            box-shadow: 0 16px 40px rgba(37, 99, 235, 0.22);
        }

        .trend-meta-card {
            background: rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 18px;
            padding: 0.85rem 1.25rem;
            min-width: 170px;
        }

        /* ── Metric Chart Cards ── */
        .trend-chart-card {
            background: #FFFFFF;
            border-radius: 24px;
            padding: 1.35rem 1.4rem;
            border: 1px solid #F1F5F9;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .trend-chart-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        /* ── Sensor Log Shell ── */
        .sensor-log-shell {
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 28px;
            padding: 1.85rem 2rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.02);
        }

        .sensor-summary-card {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 18px;
            padding: 0.75rem 1.25rem;
            min-width: 150px;
        }

        /* ── Sensor Reading Row Card ── */
        .sensor-row-card {
            background: #FFFFFF;
            border: 1px solid #F1F5F9;
            border-radius: 20px;
            padding: 1rem 1.25rem;
            margin-bottom: 0.85rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
            transition: all 0.2s ease;
        }

        .sensor-row-card:hover {
            border-color: #E2E8F0;
            transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.04);
        }

        /* ── Sensor Metric Box (7 Parameters) ── */
        .sensor-param-pill {
            background: #F8FAFC;
            border: 1px solid #F1F5F9;
            border-radius: 14px;
            padding: 0.55rem 0.65rem;
            text-align: center;
            flex: 1;
            min-width: 75px;
        }
    </style>

    <div id="device-top" class="device-page py-8">
        <div class="max-w-[1280px] mx-auto px-4 sm:px-6">

            {{-- Flash Messages --}}
            @if(session('success'))
            <div class="mb-6 p-4 rounded-xl bg-[#EAF8E8] border border-[#BBEABE] text-[#088E00] flex items-center justify-between shadow-sm animate-in fade-in duration-200">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-lg"></i>
                    <span class="text-sm font-semibold">{{ session('success') }}</span>
                </div>
            </div>
            @endif

            @if(session('error'))
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 flex items-center gap-3 shadow-sm">
                <i class="fa-solid fa-circle-exclamation text-lg"></i>
                <span class="text-sm font-semibold">{{ session('error') }}</span>
            </div>
            @endif

            {{-- Breadcrumb Navigation --}}
            <nav class="flex items-center gap-2 text-xs text-gray-500 mb-6 font-medium">
                <a href="{{ route('user.dashboard') }}" class="hover:text-gray-900 transition flex items-center gap-1.5">
                    <i class="fa-solid fa-house"></i> Dashboard
                </a>
                <span class="text-gray-300">/</span>
                <a href="{{ route('devices.index') }}" class="hover:text-gray-900 transition">
                    {{ __('ui.my_devices') }}
                </a>
                <span class="text-gray-300">/</span>
                <span class="text-gray-900 font-semibold truncate">{{ $device->name }}</span>
            </nav>

            {{-- Device Hero Header Bar --}}
            @php
                $isDeviceOnline = $latestChartPoint && $latestChartPoint->reading_time && $latestChartPoint->reading_time->diffInMinutes(now()) <= 15;
            @endphp
            <div class="bg-white rounded-2xl border border-[#E5E7EB] p-6 mb-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div>
                    <div class="flex flex-wrap items-center gap-3 mb-2">
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#111827]">
                            {{ $device->name }}
                        </h1>
                        <span id="device-status-badge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $isDeviceOnline ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                            <span class="w-2 h-2 rounded-full {{ $isDeviceOnline ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500' }}"></span>
                            <span id="device-status-text">{{ $isDeviceOnline ? 'Online (MQTT Terhubung)' : 'Standby / Menunggu Data' }}</span>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 text-xs text-gray-600">
                        <div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-gray-100 border border-gray-200 font-mono text-gray-800">
                            <span class="text-gray-400">Code:</span>
                            <strong>{{ $device->device_code }}</strong>
                            <button type="button"
                                onclick="copyDeviceCodeShow('{{ $device->device_code }}', this)"
                                class="ml-1 text-gray-400 hover:text-gray-700"
                                title="Salin Kode Perangkat">
                                <i class="fa-regular fa-copy text-xs"></i>
                            </button>
                        </div>

                        <div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-blue-800 font-mono text-[11px]">
                            <i class="fa-solid fa-satellite-dish text-blue-600"></i>
                            <span>toksisitas/devices/{{ $device->device_code }}/telemetry</span>
                        </div>

                        @if($device->location)
                        <div class="inline-flex items-center gap-1 text-gray-500">
                            <i class="fa-solid fa-location-dot text-emerald-600"></i>
                            <span>{{ $device->location }}</span>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('devices.index') }}"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-semibold text-xs transition">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Daftar Perangkat</span>
                    </a>

                    <button type="button"
                        onclick="openShowEditModal()"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 font-bold text-xs transition shadow-sm">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>{{ __('ui.edit_device') }}</span>
                    </button>

                    <button type="button"
                        onclick="confirmShowDelete()"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 font-bold text-xs transition shadow-sm">
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Hapus</span>
                    </button>
                </div>
            </div>

            {{-- 1. TOP DEVICE INFO CARDS --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-[#E5E7EB] flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-microchip text-base"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B] block">{{ __('ui.device_code') }}</span>
                        <strong class="text-sm sm:text-base font-bold text-[#111827] truncate block">{{ $device->device_code }}</strong>
                    </div>
                </div>

                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-[#E5E7EB] flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-location-dot text-base"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B] block">{{ __('ui.location') }}</span>
                        <strong class="text-sm sm:text-base font-bold text-[#111827] truncate block">{{ $device->location ?? __('ui.not_set') }}</strong>
                    </div>
                </div>

                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-[#E5E7EB] sm:col-span-2 flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-file-lines text-base"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B] block">{{ __('ui.description') }}</span>
                        <strong class="text-sm font-semibold text-[#111827] truncate block">{{ $device->description ?? __('ui.no_description') }}</strong>
                    </div>
                </div>
            </div>

            {{-- SENSOR CALIBRATION (Collapsible details) --}}
            <details id="sensor-calibration" class="group mb-6 rounded-2xl bg-white border border-[#E5E7EB] overflow-hidden shadow-sm transition" {{ request()->has('open_cal') || $errors->has('settings*') ? 'open' : '' }}>
                <summary class="px-5 sm:px-6 py-4 cursor-pointer select-none bg-white hover:bg-gray-50/80 transition flex flex-wrap items-center justify-between gap-3 list-none border-b border-transparent group-open:border-[#E5E7EB]">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-sliders"></i>
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-bold text-[#111827]">Kalibrasi Sensor</h2>
                                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full {{ $activeCalibration ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-50 text-slate-600 border border-slate-200' }}">
                                    {{ $activeCalibration ? 'Aktif sejak '.$activeCalibration->calibrated_at->format('d M Y') : 'Belum dikalibrasi' }}
                                </span>
                            </div>
                            <p class="text-xs text-[#64748B]">Koreksi linear data sensor. Klik untuk membuka/menutup formulir kalibrasi.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 text-xs font-bold text-violet-600">
                        <span>Pengaturan Kalibrasi</span>
                        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200 group-open:rotate-180"></i>
                    </div>
                </summary>

                <form method="POST" action="{{ route('devices.calibration.store', $device) }}" class="p-5 sm:p-6">
                    @csrf
                    @php
                        $calibrationLabels = [
                            'water_temperature' => ['label' => 'Suhu Air', 'unit' => '°C'],
                            'ph' => ['label' => 'pH', 'unit' => ''],
                            'dissolved_oxygen' => ['label' => 'Dissolved Oxygen', 'unit' => 'mg/L'],
                            'turbidity_ntu' => ['label' => 'Turbidity', 'unit' => 'NTU'],
                            'ec_s_m' => ['label' => 'EC', 'unit' => 'µS/cm'],
                            'tds_ppm' => ['label' => 'TDS', 'unit' => 'ppm'],
                            'orp_mv' => ['label' => 'ORP', 'unit' => 'mV'],
                        ];
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        @foreach($calibrationLabels as $field => $meta)
                            @php
                                $fieldSetting = (array) ($activeCalibration?->settings[$field] ?? []);
                                $slopeVal = $fieldSetting['slope'] ?? 1;
                                $offsetVal = $fieldSetting['offset'] ?? 0;
                            @endphp
                            <div class="rounded-xl border border-[#E5E7EB] bg-[#FAFBFC] p-3">
                                <label class="block text-xs font-bold text-[#374151] mb-2">{{ $meta['label'] }} @if($meta['unit'])<span class="font-normal text-[#64748B]">({{ $meta['unit'] }})</span>@endif</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="{{ $field }}-slope" class="block text-[10px] uppercase tracking-wide text-[#64748B] mb-1">Slope</label>
                                        <input id="{{ $field }}-slope" name="settings[{{ $field }}][slope]" type="number" step="0.000001" min="0.000001" max="10" value="{{ old("settings.{$field}.slope", $slopeVal) }}" required class="w-full rounded-lg border border-[#D1D5DB] px-2.5 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label for="{{ $field }}-offset" class="block text-[10px] uppercase tracking-wide text-[#64748B] mb-1">Offset</label>
                                        <input id="{{ $field }}-offset" name="settings[{{ $field }}][offset]" type="number" step="0.000001" min="-10000" max="10000" value="{{ old("settings.{$field}.offset", $offsetVal) }}" required class="w-full rounded-lg border border-[#D1D5DB] px-2.5 py-2 text-sm">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4">
                        <div class="md:col-span-2">
                            <label for="calibration-notes" class="block text-xs font-bold text-[#374151] mb-1.5">Catatan kalibrasi</label>
                            <input id="calibration-notes" name="notes" type="text" maxlength="1000" value="{{ old('notes') }}" placeholder="Contoh: dibandingkan dengan larutan buffer pH 7.00" class="w-full rounded-lg border border-[#D1D5DB] px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label for="calibrated-at" class="block text-xs font-bold text-[#374151] mb-1.5">Tanggal kalibrasi</label>
                            <input id="calibrated-at" name="calibrated_at" type="date" value="{{ old('calibrated_at', now()->format('Y-m-d')) }}" required class="w-full rounded-lg border border-[#D1D5DB] px-3 py-2.5 text-sm">
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-[#64748B]">Rumus: nilai hasil = nilai raw × slope + offset. Gunakan slope 1 dan offset 0 untuk sensor tanpa koreksi.</p>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-violet-600 hover:bg-violet-700 text-white px-4 py-2.5 text-sm font-bold transition">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Kalibrasi
                        </button>
                    </div>
                </form>

                @if($calibrations->count() > 1)
                    <div class="px-5 sm:px-6 pb-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#64748B] mb-2">Riwayat terakhir</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($calibrations->skip(1)->take(4) as $calibration)
                                <span class="text-xs px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-600">{{ $calibration->calibrated_at->format('d M Y') }}{{ $calibration->deactivated_at ? ' · selesai' : '' }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </details>

            {{-- 2. ALERT PANEL (Screenshot 2 Match) --}}
            <div class="device-alert-panel">
                <div class="flex items-center gap-2.5 mb-1.5">
                    <span class="w-7 h-7 rounded-lg bg-[#FEE2E2] text-[#E11D48] inline-flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </span>
                    <span class="font-bold text-[#9F1239] text-sm sm:text-base">{{ __('ui.alert') }}</span>
                </div>

                @if (count($notifications) === 0)
                <p class="text-xs text-[#9CA3AF] font-medium flex items-center gap-2 pl-9">
                    <i class="fa-regular fa-circle-check text-sm text-[#10B981]"></i>
                    {{ __('ui.no_alerts') }}
                </p>
                @else
                <ul class="space-y-1.5 pl-9 mt-2">
                    @foreach ($notifications as $notification)
                    <li class="flex items-center gap-2 text-xs font-semibold text-[#B91C1C]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#EF4444] flex-shrink-0"></span>
                        {{ $notification }}
                    </li>
                    @endforeach
                </ul>
                @endif
            </div>

            {{-- Quick Export Toolbar for this Station --}}
            <div class="flex items-center justify-between flex-wrap gap-3 mb-6 bg-white p-3.5 rounded-2xl border border-[#E5E7EB] shadow-sm">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 text-xs">
                        <i class="fa-solid fa-file-export"></i>
                    </span>
                    <span class="text-xs font-bold text-gray-800">{{ __('ui.export_quick_action') }}</span>
                    <span class="text-[11px] text-gray-500">({{ $device->name }})</span>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <a href="{{ route('user.reports.export.csv', ['device_id' => $device->id, 'range' => '7d']) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-50 border border-gray-200 text-gray-700 text-xs font-bold hover:bg-gray-100 transition-all">
                        <i class="fa-solid fa-file-csv text-emerald-600"></i>
                        <span>CSV</span>
                    </a>
                    <a href="{{ route('user.reports.export.excel', ['device_id' => $device->id, 'range' => '7d']) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-50 border border-gray-200 text-gray-700 text-xs font-bold hover:bg-gray-100 transition-all">
                        <i class="fa-solid fa-file-excel text-emerald-700"></i>
                        <span>Excel</span>
                    </a>
                    <a href="{{ route('user.reports.print-pdf', ['device_id' => $device->id, 'range' => '7d']) }}" target="_blank"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 transition-all shadow-sm shadow-blue-500/20">
                        <i class="fa-solid fa-file-pdf"></i>
                        <span>{{ __('ui.print_pdf_report') }}</span>
                    </a>
                    <a href="{{ route('user.reports', ['device_id' => $device->id]) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-black transition-all">
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                        <span>{{ __('ui.reports_and_export') }}</span>
                    </a>
                </div>
            </div>

            {{-- 3. TREND MONITOR HERO SECTION (Screenshot 2 Match) --}}
            <section id="trend-monitor" class="trend-hero mb-8">
                <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
                    <div>
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-white/20 backdrop-blur-md text-white text-xs font-extrabold tracking-wider border border-white/30 shadow-sm">
                            {{ __('ui.trend_monitor') }}
                        </span>
                        <h2 class="text-2xl sm:text-4xl font-extrabold text-white mt-3 tracking-tight drop-shadow-md">
                            {{ __('ui.trend_title') }}
                        </h2>
                        <p class="text-blue-100 text-sm sm:text-base font-medium mt-1">
                            {{ __('ui.trend_subtitle', ['device' => $device->name]) }}
                        </p>
                        <div class="flex flex-wrap items-center gap-2 mt-4">
                            @foreach (['1h' => '1 Jam', '24h' => '1 Hari', '7d' => '1 Minggu'] as $key => $label)
                                <a href="{{ route('devices.show', array_merge(['deviceId' => $device->id], request()->except('page'), ['chart_period' => $key])) }}#trend-monitor"
                                   class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition {{ $chartPeriod === $key ? 'bg-white text-[#1D4ED8] border-white shadow-sm' : 'bg-white/15 text-white border-white/30 hover:bg-white/25' }}">
                                    {{ $label }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="trend-meta-card">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-200 block">{{ __('ui.wqi_title') }}</span>
                            <strong id="val-wqi-container" class="text-sm sm:text-base font-extrabold text-white mt-0.5 block">
                                <span id="val-wqi-score">{{ $deviceWqi['has_data'] ? $deviceWqi['wqi'] . '/100' : '--' }}</span>
                                <span id="val-wqi-badge" class="text-xs font-semibold px-2 py-0.5 rounded-full ml-1 inline-block {{ $deviceWqi['badge_class'] }}">
                                    {{ $deviceWqi['category_label'] }}
                                </span>
                            </strong>
                        </div>
                        <div class="trend-meta-card">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-rose-200 block">{{ __('ui.toxicity_index') }}</span>
                            <strong id="val-toxicity-score" class="text-sm sm:text-base font-extrabold text-white mt-0.5 block">
                                {{ $deviceWqi['has_data'] ? $deviceWqi['toxicity_score'] . '/100' : '--' }}
                            </strong>
                        </div>
                        <div class="trend-meta-card">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-200 block">{{ __('ui.last_sync') }}</span>
                            <strong id="val-hero-last-sync" class="text-sm sm:text-base font-extrabold text-white mt-0.5 block">{{ $latestSync }}</strong>
                        </div>
                        <div class="trend-meta-card">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-200 block">{{ __('ui.active_device') }}</span>
                            <strong class="text-sm sm:text-base font-extrabold text-white mt-0.5 block leading-tight">
                                {{ $device->name }}
                                <span class="text-xs text-blue-100 font-normal block">{{ $device->location ?? __('ui.location_not_set') }}</span>
                            </strong>
                        </div>
                    </div>
                </div>

                {{-- ⚡ Actionable Insights Panel for This Station --}}
                @if ($deviceWqi['has_data'] && !empty($deviceWqi['insights']))
                <div class="mb-6 p-4 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20">
                    <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
                        <div class="flex items-center gap-2 text-white">
                            <span class="w-6 h-6 rounded-md bg-amber-400/20 text-amber-300 flex items-center justify-center text-xs">
                                <i class="fa-solid fa-bolt-lightning"></i>
                            </span>
                            <h3 class="text-sm font-extrabold m-0 text-white tracking-tight">{{ __('ui.actionable_insights') }}</h3>
                        </div>
                        <span class="text-xs text-blue-100 font-medium">Stasiun: {{ $device->name }}</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach ($deviceWqi['insights'] as $insight)
                        <div class="flex items-start gap-3 p-3 rounded-xl bg-white/95 border border-white/40 shadow-sm">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 {{ $insight['icon_bg'] }}">
                                <i class="{{ $insight['icon'] }} text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1 flex-wrap">
                                    <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-full border {{ $insight['badge_class'] }}">
                                        {{ $insight['urgency'] }}
                                    </span>
                                    <strong class="text-xs text-gray-900 truncate">{{ $insight['title'] }}</strong>
                                </div>
                                <p class="text-xs text-gray-700 m-0 leading-relaxed">{{ $insight['action'] }}</p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Metric Chart Grid --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    {{-- Water Temperature --}}
                    <article class="trend-chart-card md:col-span-7">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#EF4444]"></span>
                                <span class="text-xs font-extrabold text-[#64748B] uppercase tracking-wider">{{ __('ui.water_temp') }}</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#FEF2F2] text-[#EF4444] text-xs font-bold">{{ __('ui.latest_points') }}</span>
                        </div>
                        <h3 class="text-lg font-bold text-[#111827] mt-2">{{ __('ui.water_temp') }}</h3>
                        <div id="val-water-temp" class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->water_temperature, 1) }} <small class="text-base text-[#64748B] font-semibold">°C</small></div>
                        <p class="text-xs text-[#64748B] mt-1">{{ __('ui.hint_temp') }}</p>
                        <div class="relative h-[160px] mt-3">
                            <canvas id="tempChart"></canvas>
                        </div>
                    </article>

                    {{-- pH --}}
                    <article class="trend-chart-card md:col-span-5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#3B82F6]"></span>
                                <span class="text-xs font-extrabold text-[#64748B] uppercase tracking-wider">ACIDITY BALANCE</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#EFF6FF] text-[#3B82F6] text-xs font-bold">{{ __('ui.scale_0_14') }}</span>
                        </div>
                        <h3 class="text-lg font-bold text-[#111827] mt-2">pH</h3>
                        <div id="val-ph" class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->ph, 1) }}</div>
                        <p class="text-xs text-[#64748B] mt-1">{{ __('ui.hint_ph') }}</p>
                        <div class="relative h-[160px] mt-3">
                            <canvas id="phChart"></canvas>
                        </div>
                    </article>

                    {{-- Dissolved Oxygen --}}
                    <article class="trend-chart-card md:col-span-7">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span>
                                <span class="text-xs font-extrabold text-[#64748B] uppercase tracking-wider">OXYGEN LEVEL</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#ECFDF5] text-[#10B981] text-xs font-bold">Dissolved Oxygen</span>
                        </div>
                        <h3 class="text-lg font-bold text-[#111827] mt-2">DO</h3>
                        <div id="val-do" class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->dissolved_oxygen, 1) }} <small class="text-base text-[#64748B] font-semibold">mg/L</small></div>
                        <p class="text-xs text-[#64748B] mt-1">{{ __('ui.hint_do') }}</p>
                        <div class="relative h-[140px] mt-3">
                            <canvas id="doChart"></canvas>
                        </div>
                    </article>

                    {{-- Turbidity --}}
                    <article class="trend-chart-card md:col-span-5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B]"></span>
                                <span class="text-xs font-extrabold text-[#64748B] uppercase tracking-wider">WATER CLARITY</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#FFFBEB] text-[#F59E0B] text-xs font-bold">NTU</span>
                        </div>
                        <h3 class="text-lg font-bold text-[#111827] mt-2">Turbidity</h3>
                        <div id="val-turbidity" class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->turbidity_ntu, 1) }} <small class="text-base text-[#64748B] font-semibold">NTU</small></div>
                        <p class="text-xs text-[#64748B] mt-1">{{ __('ui.hint_turbidity') }}</p>
                        <div class="relative h-[140px] mt-3">
                            <canvas id="turbidityChart"></canvas>
                        </div>
                    </article>

                    {{-- EC --}}
                    <article class="trend-chart-card md:col-span-6">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#8B5CF6]"></span>
                                <span class="text-xs font-extrabold text-[#64748B] uppercase tracking-wider">CONDUCTIVITY</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#F5F3FF] text-[#8B5CF6] text-xs font-bold">us/m</span>
                        </div>
                        <h3 class="text-lg font-bold text-[#111827] mt-2">EC</h3>
                        <div id="val-ec" class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->ec_s_m, 4) }} <small class="text-base text-[#64748B] font-semibold">us/m</small></div>
                        <p class="text-xs text-[#64748B] mt-1">{{ __('ui.hint_ec') }}</p>
                        <div class="relative h-[140px] mt-3">
                            <canvas id="ecChart"></canvas>
                        </div>
                    </article>

                    {{-- TDS --}}
                    <article class="trend-chart-card md:col-span-6">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#EC4899]"></span>
                                <span class="text-xs font-extrabold text-[#64748B] uppercase tracking-wider">TOTAL DISSOLVED SOLID</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#FDF2F8] text-[#EC4899] text-xs font-bold">PPM</span>
                        </div>
                        <h3 class="text-lg font-bold text-[#111827] mt-2">TDS</h3>
                        <div id="val-tds" class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->tds_ppm, 0) }} <small class="text-base text-[#64748B] font-semibold">ppm</small></div>
                        <p class="text-xs text-[#64748B] mt-1">{{ __('ui.hint_tds') }}</p>
                        <div class="relative h-[140px] mt-3">
                            <canvas id="tdsChart"></canvas>
                        </div>
                    </article>

                    {{-- TDS EC Mod --}}
                    <article class="trend-chart-card md:col-span-7">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#0EA5E9]"></span>
                                <span class="text-xs font-extrabold text-[#64748B] uppercase tracking-wider">DERIVED VALUE</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#F0F9FF] text-[#0EA5E9] text-xs font-bold">mg/L</span>
                        </div>
                        <h3 class="text-lg font-bold text-[#111827] mt-2">TDS EC Mod</h3>
                        <div id="val-tds-ec-mod" class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->tds_ec_mod, 1) }} <small class="text-base text-[#64748B] font-semibold">mg/L</small></div>
                        <p class="text-xs text-[#64748B] mt-1">{{ __('ui.hint_tds_ec_mod') }}</p>
                        <div class="relative h-[140px] mt-3">
                            <canvas id="tdsEcModChart"></canvas>
                        </div>
                    </article>

                    {{-- ORP --}}
                    <article class="trend-chart-card md:col-span-5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#64748B]"></span>
                                <span class="text-xs font-extrabold text-[#64748B] uppercase tracking-wider">OXIDATION REDUCTION</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#F1F5F9] text-[#64748B] text-xs font-bold">mV</span>
                        </div>
                        <h3 class="text-lg font-bold text-[#111827] mt-2">ORP</h3>
                        <div id="val-orp" class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->orp_mv, 0) }} <small class="text-base text-[#64748B] font-semibold">mV</small></div>
                        <p class="text-xs text-[#64748B] mt-1">{{ __('ui.hint_orp') }}</p>
                        <div class="relative h-[140px] mt-3">
                            <canvas id="orpChart"></canvas>
                        </div>
                    </article>
                </div>
            </section>

            {{-- 4. TIME FILTER --}}
            <div class="flex items-center justify-between gap-4 mb-4">
                <form method="GET" action="{{ route('devices.show', $device->id) }}#sensor-table" class="flex items-center gap-2">
                    @if(request('chart_period'))
                        <input type="hidden" name="chart_period" value="{{ request('chart_period') }}">
                    @endif
                    <label for="filter" class="text-xs sm:text-sm font-semibold text-[#4B5563]">{{ __('ui.filter_time') }}</label>
                    <select name="filter" id="filter" onchange="this.form.submit()" class="px-3 py-1.5 text-xs sm:text-sm font-medium border border-[#E5E7EB] rounded-xl bg-white focus:border-[#0AB600] focus:ring-2 focus:ring-[#0AB600]/20 outline-none transition">
                        <option value="">{{ __('ui.all') }}</option>
                        <option value="daily" {{ request('filter') === 'daily' ? 'selected' : '' }}>{{ __('ui.daily') }}</option>
                        <option value="weekly" {{ request('filter') === 'weekly' ? 'selected' : '' }}>{{ __('ui.weekly') }}</option>
                        <option value="monthly" {{ request('filter') === 'monthly' ? 'selected' : '' }}>{{ __('ui.monthly') }}</option>
                        <option value="yearly" {{ request('filter') === 'yearly' ? 'selected' : '' }}>{{ __('ui.yearly') }}</option>
                    </select>
                </form>
            </div>

            {{-- 5. SENSOR LOG SECTION (Screenshot 1 Match) --}}
            <section id="sensor-table" class="sensor-log-shell">
                <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
                    <div>
                        <span class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-[#EEF2FF] text-[#4338CA] text-xs font-extrabold tracking-wider">
                            {{ __('ui.sensor_log') }}
                        </span>
                        <h3 class="text-2xl font-extrabold text-[#111827] mt-3 tracking-tight">
                            {{ __('ui.all_sensor_readings') }}
                        </h3>
                        <p class="text-sm text-[#6B7280] mt-1">
                            {{ __('ui.sensor_table_note') }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="sensor-summary-card">
                            <strong id="val-total-readings" class="text-2xl font-extrabold text-[#111827] block">{{ number_format($rowCount, 0, ',', '.') }}</strong>
                            <span class="text-xs text-[#6B7280] font-medium block mt-0.5">{{ __('ui.total_sensor_data') }}</span>
                        </div>
                        <div class="sensor-summary-card">
                            <strong id="val-table-last-sync" class="text-base font-extrabold text-[#111827] block">{{ $latestSync }}</strong>
                            <span class="text-xs text-[#6B7280] font-medium block mt-0.5">{{ __('ui.last_synced') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Table Head Label Row --}}
                <div class="hidden xl:grid grid-cols-12 gap-3 px-4 pb-3 text-[11px] font-extrabold text-[#94A3B8] uppercase tracking-wider">
                    <div class="col-span-3">READING #</div>
                    <div class="col-span-7 grid grid-cols-7 gap-2 text-center">
                        <div>TEMP</div>
                        <div>PH</div>
                        <div>DO</div>
                        <div>TURBIDITY</div>
                        <div>EC</div>
                        <div>TDS</div>
                        <div>ORP</div>
                    </div>
                    <div class="col-span-2 text-center">STATUS</div>
                </div>

                {{-- Reading Row Cards --}}
                <div id="sensor-table-container" class="space-y-3">
                    @forelse($combinedReadings as $index => $reading)
                    @php
                    $readingTime = $reading->reading_time ? \Carbon\Carbon::parse($reading->reading_time) : null;
                    $riskTone = $resolveRiskTone($reading->risk_level);
                    $displayIndex = $pageFirstItem + $index;
                    @endphp

                    <div class="sensor-row-card">
                        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                            {{-- 1. Reading Info --}}
                            <div class="flex items-start gap-3 xl:w-[28%] min-w-0">
                                <span class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] font-extrabold text-sm flex items-center justify-center flex-shrink-0">
                                    {{ str_pad((string) $displayIndex, 2, '0', STR_PAD_LEFT) }}
                                </span>
                                <div class="min-w-0">
                                    <strong class="text-sm font-bold text-[#111827] truncate block">{{ $device->name }}</strong>
                                    <span class="text-xs text-[#64748B] block mt-0.5">
                                        {{ $readingTime ? $readingTime->format('d M Y') : '--' }} · {{ $readingTime ? $readingTime->format('H:i:s') : '--' }}
                                    </span>
                                    <span class="text-[11px] font-mono text-[#94A3B8] block">{{ $device->device_code }}</span>
                                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                                        <span class="text-[10px] font-semibold text-[#64748B] bg-[#F8FAFC] border border-[#E2E8F0] px-2 py-0.5 rounded-md">
                                            Env {{ $formatMetric($reading->env_temperature ?? null, 1, ' °C') }}
                                        </span>
                                        <span class="text-[10px] font-semibold text-[#64748B] bg-[#F8FAFC] border border-[#E2E8F0] px-2 py-0.5 rounded-md">
                                            TDS EC Mod {{ $formatMetric($reading->tds_ec_mod ?? null, 1, ' mg/L') }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- 2. 7 Parameter Metric Pills --}}
                            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 flex-1 min-w-0">
                                {{-- Water Temp --}}
                                <div class="sensor-param-pill">
                                    <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">WATER</span>
                                    <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">{{ $formatMetric($reading->water_temperature, 1, ' °C') }}</span>
                                </div>

                                {{-- Acidity (pH) --}}
                                <div class="sensor-param-pill">
                                    <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">ACIDITY</span>
                                    <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">{{ $formatMetric($reading->ph, 1) }}</span>
                                </div>

                                {{-- Oxygen (DO) --}}
                                <div class="sensor-param-pill">
                                    <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">OXYGEN</span>
                                    <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">{{ $formatMetric($reading->dissolved_oxygen, 1, ' mg/L') }}</span>
                                </div>

                                {{-- Clarity (Turbidity) --}}
                                <div class="sensor-param-pill">
                                    <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">CLARITY</span>
                                    <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">{{ $formatMetric($reading->turbidity_ntu, 1, ' NTU') }}</span>
                                </div>

                                {{-- Conduct (EC) --}}
                                <div class="sensor-param-pill">
                                    <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">CONDUCT</span>
                                    <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">{{ $formatMetric($reading->ec_s_m, 4, ' us/m') }}</span>
                                </div>

                                {{-- Solid (TDS) --}}
                                <div class="sensor-param-pill">
                                    <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">SOLID</span>
                                    <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">{{ $formatMetric($reading->tds_ppm, 0, ' ppm') }}</span>
                                </div>

                                {{-- Redox (ORP) --}}
                                <div class="sensor-param-pill">
                                    <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">REDOX</span>
                                    <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">{{ $formatMetric($reading->orp_mv, 0, ' mV') }}</span>
                                </div>
                            </div>

                            {{-- 3. Status --}}
                            <div class="flex flex-col items-center justify-center min-w-[100px]">
                                <span class="px-3.5 py-1 rounded-full text-xs font-bold {{ $riskTone['class'] }}">
                                    {{ $riskTone['label'] }}
                                </span>
                                <span class="text-[11px] text-[#64748B] font-semibold mt-1">
                                    {{ $riskTone['score'] }} {{ __('ui.risk') }}
                                </span>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="py-16 text-center text-[#9CA3AF] border border-dashed border-[#E2E8F0] rounded-2xl">
                        <i class="fa-solid fa-chart-line text-3xl mb-2 text-[#CBD5E1] block"></i>
                        {{ __('ui.no_sensor_readings') }}
                    </div>
                    @endforelse
                </div>

                {{-- Pagination / Footer --}}
                <div class="flex flex-wrap items-center justify-between gap-4 mt-6 pt-4 border-t border-[#E5E7EB] text-xs text-[#6B7280]">
                    <span>
                        {{ __('ui.showing_entries', [
                            'first' => number_format($pageFirstItem, 0, ',', '.'),
                            'last' => number_format($pageLastItem, 0, ',', '.'),
                            'total' => number_format($rowCount, 0, ',', '.'),
                            'device' => $device->name,
                        ]) }}
                    </span>
                    <span>{{ $device->location ?? __('ui.device_location_not_set') }}</span>
                </div>

                @if ($combinedReadings->hasPages())
                <div class="mt-4">
                    {{ $combinedReadings->onEachSide(1)->links() }}
                </div>
                @endif
            </section>

        </div>
    </div>

    {{-- Chart.js Scripts --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        window.deviceCharts = window.deviceCharts || {};

        function safeNum(value) {
            return value == null ? null : parseFloat(value);
        }

        function buildLineChart(config) {
            const canvas = document.getElementById(config.id);
            if (!canvas) return null;

            const ctx = canvas.getContext('2d');
            const gradient = ctx.createLinearGradient(0, 0, 0, canvas.clientHeight || 180);
            gradient.addColorStop(0, config.fillTop);
            gradient.addColorStop(1, config.fillBottom);

            const chartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: config.labels,
                    datasets: [{
                        label: config.label,
                        data: config.data.map(safeNum),
                        borderColor: config.borderColor,
                        backgroundColor: gradient,
                        borderWidth: 2.5,
                        pointRadius: 2.5,
                        pointHoverRadius: 4.5,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: config.borderColor,
                        pointBorderWidth: 2,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    responsive: true,
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.92)',
                            padding: 10,
                            displayColors: false,
                            titleFont: {
                                size: 11,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: 12
                            }
                        }
                    },
                    scales: {
                        x: {
                            display: false,
                            grid: {
                                display: false
                            }
                        },
                        y: {
                            beginAtZero: config.beginAtZero ?? true,
                            min: config.min,
                            max: config.max,
                            ticks: {
                                color: '#94A3B8',
                                font: {
                                    size: 10,
                                    weight: '600'
                                },
                                padding: 6
                            },
                            grid: {
                                color: 'rgba(226, 232, 240, 0.6)',
                                drawBorder: false
                            }
                        }
                    }
                }
            });

            window.deviceCharts[config.id] = chartInstance;
            return chartInstance;
        }

        @php $chartLabelFormat = $chartPeriod === '1h' ? 'H:i' : 'd M H:i'; @endphp
        const currentChartPeriod = @json($chartPeriod);
        const labelsBasic = @json($chartLama->pluck('reading_time')->map(fn($t) => \Carbon\Carbon::parse($t)->format($chartLabelFormat)));
        const tempData = @json($chartLama->pluck('water_temperature'));
        const phData = @json($chartLama->pluck('ph'));
        const doData = @json($chartLama->pluck('dissolved_oxygen'));

        const labelsQuality = @json($chartBaru->pluck('reading_time')->map(fn($t) => \Carbon\Carbon::parse($t)->format($chartLabelFormat)));
        const turbidityData = @json($chartBaru->pluck('turbidity_ntu'));
        const ecData = @json($chartBaru->pluck('ec_s_m'));
        const tdsData = @json($chartBaru->pluck('tds_ppm'));
        const tdsEcModData = @json($chartBaru->pluck('tds_ec_mod'));
        const orpData = @json($chartBaru->pluck('orp_mv'));

        buildLineChart({
            id: 'tempChart',
            labels: labelsBasic,
            data: tempData,
            label: 'Suhu Air (°C)',
            borderColor: '#ef4444',
            fillTop: 'rgba(239, 68, 68, 0.2)',
            fillBottom: 'rgba(239, 68, 68, 0.01)'
        });

        buildLineChart({
            id: 'phChart',
            labels: labelsBasic,
            data: phData,
            label: 'pH',
            borderColor: '#3b82f6',
            fillTop: 'rgba(59, 130, 246, 0.2)',
            fillBottom: 'rgba(59, 130, 246, 0.01)',
            beginAtZero: false,
            min: 0,
            max: 14
        });

        buildLineChart({
            id: 'doChart',
            labels: labelsBasic,
            data: doData,
            label: 'DO (mg/L)',
            borderColor: '#10b981',
            fillTop: 'rgba(16, 185, 129, 0.2)',
            fillBottom: 'rgba(16, 185, 129, 0.01)'
        });

        buildLineChart({
            id: 'turbidityChart',
            labels: labelsQuality,
            data: turbidityData,
            label: 'Turbidity (NTU)',
            borderColor: '#f59e0b',
            fillTop: 'rgba(245, 158, 11, 0.2)',
            fillBottom: 'rgba(245, 158, 11, 0.01)'
        });

        buildLineChart({
            id: 'ecChart',
            labels: labelsQuality,
            data: ecData,
            label: 'EC (us/m)',
            borderColor: '#8b5cf6',
            fillTop: 'rgba(139, 92, 246, 0.2)',
            fillBottom: 'rgba(139, 92, 246, 0.01)'
        });

        buildLineChart({
            id: 'tdsChart',
            labels: labelsQuality,
            data: tdsData,
            label: 'TDS (PPM)',
            borderColor: '#ec4899',
            fillTop: 'rgba(236, 72, 153, 0.2)',
            fillBottom: 'rgba(236, 72, 153, 0.01)'
        });

        buildLineChart({
            id: 'tdsEcModChart',
            labels: labelsQuality,
            data: tdsEcModData,
            label: 'TDS EC Mod (mg/L)',
            borderColor: '#0ea5e9',
            fillTop: 'rgba(14, 165, 233, 0.2)',
            fillBottom: 'rgba(14, 165, 233, 0.01)'
        });

        buildLineChart({
            id: 'orpChart',
            labels: labelsQuality,
            data: orpData,
            label: 'ORP (mV)',
            borderColor: '#64748b',
            fillTop: 'rgba(100, 116, 139, 0.2)',
            fillBottom: 'rgba(100, 116, 139, 0.01)',
            beginAtZero: false
        });

        // ── Real-Time WebSockets (Laravel Reverb & Echo) ──
        function pushChartPoint(chartId, label, value) {
            const chart = window.deviceCharts ? window.deviceCharts[chartId] : null;
            if (!chart || value === null || value === undefined || isNaN(value)) return;

            chart.data.labels.push(label);
            chart.data.datasets[0].data.push(parseFloat(value));

            if (currentChartPeriod === '1h' && chart.data.labels.length > 25) {
                chart.data.labels.shift();
                chart.data.datasets[0].data.shift();
            }
            chart.update('none');
        }

        function showRealtimeToast(msg) {
            let container = document.getElementById('realtime-toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'realtime-toast-container';
                container.className = 'fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none';
                document.body.appendChild(container);
            }

            const toast = document.createElement('div');
            toast.className = 'pointer-events-auto bg-gray-900/95 backdrop-blur text-white text-xs font-semibold px-4 py-3 rounded-xl shadow-xl border border-gray-700 flex items-center gap-3 animate-in fade-in slide-in-from-bottom-3 duration-200';
            toast.innerHTML = `
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
                <span class="flex-1">${msg}</span>
            `;

            container.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('opacity-0', 'transition-opacity', 'duration-300');
                setTimeout(() => toast.remove(), 300);
            }, 4500);
        }

        function handleLiveTelemetry(data) {
            if (!data || !data.reading) return;

            const reading = data.reading;
            const device = data.device || {};
            const wqi = data.wqi || null;

            // 1. Update online status badge
            const statusBadge = document.getElementById('device-status-badge');
            const statusText = document.getElementById('device-status-text');
            if (statusBadge && statusText) {
                statusBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 transition-all';
                statusText.textContent = 'Online (Real-Time Reverb)';
                const dot = statusBadge.querySelector('span');
                if (dot) dot.className = 'w-2 h-2 rounded-full bg-emerald-500 animate-pulse';
            }

            // 2. Format metrics
            const format = (val, decimals = 1, suffix = '') => {
                if (val === null || val === undefined) return '--';
                return parseFloat(val).toFixed(decimals) + suffix;
            };

            // Update 8 Metric Cards
            const elTemp = document.getElementById('val-water-temp');
            if (elTemp && reading.water_temperature !== undefined) {
                elTemp.innerHTML = `${format(reading.water_temperature, 1)} <small class="text-base text-[#64748B] font-semibold">°C</small>`;
            }
            const elPh = document.getElementById('val-ph');
            if (elPh && reading.ph !== undefined) {
                elPh.textContent = format(reading.ph, 1);
            }
            const elDo = document.getElementById('val-do');
            if (elDo && reading.dissolved_oxygen !== undefined) {
                elDo.innerHTML = `${format(reading.dissolved_oxygen, 1)} <small class="text-base text-[#64748B] font-semibold">mg/L</small>`;
            }
            const elTurb = document.getElementById('val-turbidity');
            if (elTurb && reading.turbidity_ntu !== null && reading.turbidity_ntu !== undefined) {
                elTurb.innerHTML = `${format(reading.turbidity_ntu, 1)} <small class="text-base text-[#64748B] font-semibold">NTU</small>`;
            }
            const elEc = document.getElementById('val-ec');
            if (elEc && reading.ec_s_m !== null && reading.ec_s_m !== undefined) {
                elEc.innerHTML = `${format(reading.ec_s_m, 4)} <small class="text-base text-[#64748B] font-semibold">us/m</small>`;
            }
            const elTds = document.getElementById('val-tds');
            if (elTds && reading.tds_ppm !== null && reading.tds_ppm !== undefined) {
                elTds.innerHTML = `${Math.round(reading.tds_ppm)} <small class="text-base text-[#64748B] font-semibold">ppm</small>`;
            }
            const elTdsMod = document.getElementById('val-tds-ec-mod');
            if (elTdsMod && reading.tds_ec_mod !== null && reading.tds_ec_mod !== undefined) {
                elTdsMod.innerHTML = `${format(reading.tds_ec_mod, 1)} <small class="text-base text-[#64748B] font-semibold">mg/L</small>`;
            }
            const elOrp = document.getElementById('val-orp');
            if (elOrp && reading.orp_mv !== null && reading.orp_mv !== undefined) {
                elOrp.innerHTML = `${Math.round(reading.orp_mv)} <small class="text-base text-[#64748B] font-semibold">mV</small>`;
            }

            // Update Hero Meta
            const timeFormatted = reading.reading_time_formatted || new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            const heroSync = document.getElementById('val-hero-last-sync');
            if (heroSync) heroSync.textContent = timeFormatted;
            const tableSync = document.getElementById('val-table-last-sync');
            if (tableSync) tableSync.textContent = timeFormatted;

            if (wqi) {
                const wqiScore = document.getElementById('val-wqi-score');
                if (wqiScore && wqi.wqi !== undefined) wqiScore.textContent = `${wqi.wqi}/100`;
                const wqiBadge = document.getElementById('val-wqi-badge');
                if (wqiBadge && wqi.category_label) {
                    wqiBadge.textContent = wqi.category_label;
                    wqiBadge.className = `text-xs font-semibold px-2 py-0.5 rounded-full ml-1 inline-block ${wqi.badge_class || 'bg-emerald-100 text-emerald-800'}`;
                }
                const toxScore = document.getElementById('val-toxicity-score');
                if (toxScore && wqi.toxicity_score !== undefined) toxScore.textContent = `${wqi.toxicity_score}/100`;
            }

            // 3. Update Chart.js instances
            const nowTime = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            pushChartPoint('tempChart', nowTime, reading.water_temperature);
            pushChartPoint('phChart', nowTime, reading.ph);
            pushChartPoint('doChart', nowTime, reading.dissolved_oxygen);
            if (reading.turbidity_ntu !== null) pushChartPoint('turbidityChart', nowTime, reading.turbidity_ntu);
            if (reading.ec_s_m !== null) pushChartPoint('ecChart', nowTime, reading.ec_s_m);
            if (reading.tds_ppm !== null) pushChartPoint('tdsChart', nowTime, reading.tds_ppm);
            if (reading.tds_ec_mod !== null) pushChartPoint('tdsEcModChart', nowTime, reading.tds_ec_mod);
            if (reading.orp_mv !== null) pushChartPoint('orpChart', nowTime, reading.orp_mv);

            // 4. Update total readings counter
            const totalEl = document.getElementById('val-total-readings');
            if (totalEl) {
                const curTotal = parseInt(totalEl.textContent.replace(/\D/g, '') || '0') + 1;
                totalEl.textContent = new Intl.NumberFormat('id-ID').format(curTotal);
            }

            // 5. Prepend new row in sensor table
            const tableContainer = document.getElementById('sensor-table-container');
            if (tableContainer) {
                const newRow = document.createElement('div');
                newRow.className = 'sensor-row-card border-l-4 border-l-[#0AB600] animate-in fade-in slide-in-from-top-2 duration-300';
                newRow.innerHTML = `
                    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                        <div class="flex items-start gap-3 xl:w-[28%] min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 font-extrabold text-xs flex items-center justify-center flex-shrink-0 animate-pulse">
                                NEW
                            </span>
                            <div class="min-w-0">
                                <strong class="text-sm font-bold text-[#111827] truncate block">${device.name || 'Perangkat'}</strong>
                                <span class="text-xs text-[#64748B] block mt-0.5">
                                    ${timeFormatted} <span class="text-emerald-600 font-semibold">(Real-Time Reverb)</span>
                                </span>
                                <span class="text-[11px] font-mono text-[#94A3B8] block">${device.device_code || ''}</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 flex-1 min-w-0">
                            <div class="sensor-param-pill">
                                <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">WATER</span>
                                <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">${format(reading.water_temperature, 1, ' °C')}</span>
                            </div>
                            <div class="sensor-param-pill">
                                <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">ACIDITY</span>
                                <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">${format(reading.ph, 1)}</span>
                            </div>
                            <div class="sensor-param-pill">
                                <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">DO</span>
                                <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">${format(reading.dissolved_oxygen, 1, ' mg/L')}</span>
                            </div>
                            <div class="sensor-param-pill">
                                <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">TURBIDITY</span>
                                <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">${format(reading.turbidity_ntu, 1, ' NTU')}</span>
                            </div>
                            <div class="sensor-param-pill">
                                <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">EC</span>
                                <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">${format(reading.ec_s_m, 4, ' us/m')}</span>
                            </div>
                            <div class="sensor-param-pill">
                                <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">TDS</span>
                                <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">${reading.tds_ppm !== null ? Math.round(reading.tds_ppm) + ' ppm' : '--'}</span>
                            </div>
                            <div class="sensor-param-pill">
                                <span class="text-[10px] font-extrabold uppercase text-[#94A3B8] tracking-wider block">ORP</span>
                                <span class="text-xs font-extrabold text-[#111827] mt-0.5 block whitespace-nowrap">${reading.orp_mv !== null ? Math.round(reading.orp_mv) + ' mV' : '--'}</span>
                            </div>
                        </div>
                        <div class="xl:w-[12%] flex items-center justify-center">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fa-solid fa-satellite-dish text-[10px]"></i> Live
                            </span>
                        </div>
                    </div>
                `;
                tableContainer.prepend(newRow);
            }

            // 6. Floating notification toast
            showRealtimeToast(`📡 Data telemetri baru diterima via Reverb WebSocket (${format(reading.water_temperature, 1)}°C, pH ${format(reading.ph, 1)}, DO ${format(reading.dissolved_oxygen, 1)}mg/L)`);
        }

        // ── Laravel Echo / Reverb Initialization ──
        function initEchoListener() {
            const connect = () => {
                if (window.Echo) {
                    const deviceId = {{ $device->id }};
                    const channelName = 'telemetry.device.' + deviceId;
                    console.log('[Echo:Reverb] Subscribing to public channel:', channelName);

                    window.Echo.channel(channelName)
                        .listen('.TelemetryReceived', (data) => {
                            console.log('[Echo:TelemetryReceived] Received live packet:', data);
                            handleLiveTelemetry(data);
                        });
                } else {
                    console.warn('[Echo] window.Echo not yet loaded, retrying...');
                    setTimeout(connect, 1000);
                }
            };

            connect();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initEchoListener);
        } else {
            initEchoListener();
        }

        // ── Device Code Copy ──
        function copyDeviceCodeShow(code, btn) {
            navigator.clipboard.writeText(code).then(() => {
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.className = 'fa-solid fa-check text-emerald-600 text-xs';
                    setTimeout(() => {
                        icon.className = 'fa-regular fa-copy text-xs';
                    }, 2000);
                }
            }).catch(err => alert('Gagal menyalin: ' + err));
        }

        // ── Edit Modal Handlers ──
        function openShowEditModal() {
            const modal = document.getElementById('modal-show-edit-device');
            if (modal) {
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeShowEditModal() {
            const modal = document.getElementById('modal-show-edit-device');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }

        // ── Delete Modal Handlers ──
        function confirmShowDelete() {
            const modal = document.getElementById('modal-show-delete-device');
            if (modal) {
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeShowDeleteModal() {
            const modal = document.getElementById('modal-show-delete-device');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }

        // ── Backdrop & Escape Key Handlers ──
        ['modal-show-edit-device', 'modal-show-delete-device'].forEach(id => {
            const modal = document.getElementById(id);
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) {
                        modal.classList.add('hidden');
                        document.body.classList.remove('overflow-hidden');
                    }
                });
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeShowEditModal();
                closeShowDeleteModal();
            }
        });
    </script>

    {{-- MODAL: Edit Device --}}
    <div id="modal-show-edit-device" tabindex="-1" aria-modal="true" role="dialog" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-sm p-3 sm:p-6 flex items-center justify-center min-h-screen">
        <div class="relative w-full max-w-lg bg-white rounded-2xl border border-[#E5E7EB] shadow-2xl my-auto flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-3rem)] overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            <form action="{{ route('devices.update', $device) }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                @method('PUT')

                {{-- Modal Header --}}
                <div class="flex items-center justify-between px-6 py-4 border-b border-[#E5E7EB] bg-white shrink-0">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-amber-50 text-amber-600 border border-amber-200">
                            <i class="fa-solid fa-pen-to-square text-sm"></i>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-[#111827]">{{ __('ui.edit_device') }}</h3>
                            <span class="font-mono text-[11px] text-gray-500">Kode: {{ $device->device_code }}</span>
                        </div>
                    </div>
                    <button type="button" onclick="closeShowEditModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition text-lg leading-none" aria-label="Close modal">&times;</button>
                </div>

                {{-- Modal Body --}}
                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                    <div>
                        <label for="show-edit-name" class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-1.5">
                            {{ __('ui.device_name') }} <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                            id="show-edit-name"
                            name="name"
                            value="{{ old('name', $device->name) }}"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#E5E7EB] bg-[#FAFBFC] focus:bg-white focus:border-[#0AB600] focus:ring-2 focus:ring-[#0AB600]/20 text-sm outline-none transition"
                            required>
                    </div>

                    <div>
                        <label for="show-edit-location" class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-1.5">
                            {{ __('ui.location') }}
                        </label>
                        <input type="text"
                            id="show-edit-location"
                            name="location"
                            value="{{ old('location', $device->location) }}"
                            placeholder="e.g. Waduk Cirata Blok A-4"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#E5E7EB] bg-[#FAFBFC] focus:bg-white focus:border-[#0AB600] focus:ring-2 focus:ring-[#0AB600]/20 text-sm outline-none transition">
                    </div>

                    <div>
                        <label for="show-edit-description" class="block text-xs font-bold uppercase tracking-wider text-[#4B5563] mb-1.5">
                            {{ __('ui.description') }}
                        </label>
                        <textarea id="show-edit-description"
                            name="description"
                            rows="3"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#E5E7EB] bg-[#FAFBFC] focus:bg-white focus:border-[#0AB600] focus:ring-2 focus:ring-[#0AB600]/20 text-sm outline-none transition resize-none">{{ old('description', $device->description) }}</textarea>
                    </div>

                    <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 text-[11px] text-gray-600 flex items-center justify-between">
                        <span>Topik MQTT Perangkat:</span>
                        <code class="font-mono text-gray-800 font-bold">toksisitas/devices/{{ $device->device_code }}/telemetry</code>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-[#E5E7EB] bg-[#F9FAFB] shrink-0">
                    <button type="button" onclick="closeShowEditModal()" class="px-4 py-2.5 rounded-xl border border-[#E5E7EB] bg-white text-[#4B5563] font-semibold text-sm hover:bg-gray-100 transition">
                        {{ __('ui.cancel') }}
                    </button>
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0AB600] hover:bg-[#089A00] text-white font-semibold text-sm shadow-sm transition">
                        <i class="fa-solid fa-floppy-disk text-xs"></i>
                        {{ __('ui.save_changes') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL: Konfirmasi Hapus Device --}}
    <div id="modal-show-delete-device" tabindex="-1" aria-modal="true" role="dialog" class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-sm p-4 flex items-center justify-center min-h-screen">
        <div class="relative w-full max-w-md bg-white rounded-2xl border border-gray-200 shadow-2xl p-6 overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            <div class="text-center">
                <span class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-red-50 text-red-600 mb-4 border border-red-100">
                    <i class="fa-solid fa-triangle-exclamation text-2xl"></i>
                </span>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Hapus Perangkat {{ $device->name }}?</h3>
                <p class="text-xs text-gray-600 mb-5 leading-relaxed">
                    Apakah Anda yakin ingin menghapus perangkat <strong class="text-gray-900">{{ $device->name }}</strong> (<span class="font-mono text-gray-700">{{ $device->device_code }}</span>)? Seluruh riwayat data telemetri dan profil kalibrasinya akan dihapus secara permanen.
                </p>
            </div>

            <form method="POST" action="{{ route('devices.destroy', $device) }}">
                @csrf
                @method('DELETE')
                <div class="flex items-center justify-center gap-3">
                    <button type="button" onclick="closeShowDeleteModal()" class="w-1/2 px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-gray-700 font-semibold text-xs hover:bg-gray-100 transition">
                        {{ __('ui.cancel') }}
                    </button>
                    <button type="submit" class="w-1/2 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold text-xs shadow-sm transition">
                        <i class="fa-solid fa-trash-can"></i>
                        Ya, Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>