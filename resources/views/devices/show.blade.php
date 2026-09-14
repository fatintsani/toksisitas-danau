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

    $latestChartPoint = $chartLama->last();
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

            {{-- SENSOR CALIBRATION & REMOTE CONTROL --}}
            <section id="sensor-calibration" x-data="{
                activeTab: 'remote',
                selectedField: 'ph',
                sensors: {{ json_encode($calibrationStatus['sensor_health']) }},
                refValue: '',
                customCurrent: '',
                slopeValue: 1.0,
                applyMode: 'now',
                scheduledTime: '{{ now()->format('Y-m-d\TH:i') }}',
                resetModalOpen: false,
                get currentSensor() {
                    return this.sensors[this.selectedField] || {};
                },
                get effectiveCurrentValue() {
                    if (this.customCurrent !== '') return parseFloat(this.customCurrent) || 0;
                    return this.currentSensor.current_value !== null ? parseFloat(this.currentSensor.current_value) : (this.currentSensor.raw_value !== null ? parseFloat(this.currentSensor.raw_value) : 0);
                },
                get calculatedOffset() {
                    if (this.refValue === '') return null;
                    const ref = parseFloat(this.refValue);
                    if (isNaN(ref)) return null;
                    const curr = this.effectiveCurrentValue;
                    const slope = parseFloat(this.slopeValue) || 1.0;
                    return (ref - (curr * slope)).toFixed(4);
                },
                selectForCalibration(field) {
                    this.selectedField = field;
                    this.activeTab = 'remote';
                    this.refValue = '';
                    this.customCurrent = '';
                    this.slopeValue = this.sensors[field]?.slope || 1.0;
                    $nextTick(() => {
                        const el = document.getElementById('ref-value-input');
                        if (el) el.focus();
                    });
                }
            }" class="mb-6 rounded-2xl bg-white border border-[#E5E7EB] shadow-sm overflow-hidden">
                {{-- Header Bar --}}
                <div class="px-5 sm:px-6 py-4 border-b border-[#E5E7EB] bg-gradient-to-r from-slate-50 via-white to-slate-50 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-violet-600 text-white flex items-center justify-center shadow-md shadow-violet-200">
                            <i class="fa-solid fa-sliders"></i>
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-bold text-[#111827]">Kalibrasi & Kesehatan Sensor</h2>
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $calibrationStatus['badge_class'] }}">
                                    <i class="fa-solid {{ $calibrationStatus['icon'] }} mr-1"></i> {{ $calibrationStatus['label'] }}
                                </span>
                            </div>
                            <p class="text-xs text-[#64748B]">Koreksi digital diterapkan pada data telemetri danau dari perangkat ini.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($activeCalibration)
                            <span class="text-xs font-medium px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">
                                <i class="fa-regular fa-calendar-check text-slate-500 mr-1"></i> Aktif sejak {{ $activeCalibration->calibrated_at->format('d M Y') }}
                                @if($calibrationStatus['days_since'] !== null)
                                    <span class="font-bold text-violet-700">({{ $calibrationStatus['days_since'] }} hari lalu)</span>
                                @endif
                            </span>
                        @else
                            <span class="text-xs font-medium px-3 py-1.5 rounded-lg bg-slate-100 text-slate-600 border border-slate-200">
                                <i class="fa-regular fa-circle-question text-slate-400 mr-1"></i> Menggunakan Default Pabrik
                            </span>
                        @endif

                        @if($scheduledCalibration)
                            <span class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 animate-pulse">
                                <i class="fa-regular fa-clock mr-1"></i> Kalibrasi terjadwal: {{ $scheduledCalibration->calibrated_at->format('d M Y H:i') }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Status & Recommendation Banner --}}
                <div class="p-5 sm:px-6 bg-slate-50/60 border-b border-[#E5E7EB]">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-4 rounded-xl {{ $calibrationStatus['badge_class'] }}">
                        <div class="flex items-start gap-3">
                            <span class="text-xl mt-0.5">
                                <i class="fa-solid {{ $calibrationStatus['icon'] }}"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-bold">{{ $calibrationStatus['label'] }}</h3>
                                <p class="text-xs mt-0.5 opacity-90">{{ $calibrationStatus['recommendation'] }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 text-xs self-end md:self-center flex-shrink-0">
                            @if($calibrationStatus['next_due_date'])
                                <div class="bg-white/80 backdrop-blur px-3 py-1.5 rounded-lg border border-current/20">
                                    <span class="opacity-75">Batas Kalibrasi Ulang:</span>
                                    <span class="font-bold">{{ $calibrationStatus['next_due_date']->format('d M Y') }}</span>
                                    @if($calibrationStatus['days_remaining'] !== null)
                                        <span class="font-semibold">({{ $calibrationStatus['days_remaining'] >= 0 ? 'sisa '.$calibrationStatus['days_remaining'].' hari' : 'terlewat '.abs($calibrationStatus['days_remaining']).' hari' }})</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Per-Sensor Health Quick Cards --}}
                    <div class="mt-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Status Kalibrasi 7 Parameter Probe</span>
                            <span class="text-[11px] text-[#64748B]">Klik parameter untuk kalibrasi cepat 1-titik</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2.5">
                            @foreach($calibrationStatus['sensor_health'] as $fKey => $sHealth)
                                <button type="button" @click="selectForCalibration('{{ $fKey }}')"
                                    :class="selectedField === '{{ $fKey }}' ? 'ring-2 ring-violet-600 border-violet-400 bg-violet-50/40' : 'border-[#E5E7EB] bg-white hover:border-violet-300 hover:bg-slate-50'"
                                    class="p-2.5 rounded-xl border text-left transition flex flex-col justify-between group cursor-pointer shadow-2xs">
                                    <div>
                                        <div class="flex items-center justify-between gap-1 mb-1">
                                            <i class="fa-solid {{ $sHealth['meta']['icon'] }} text-xs" style="color: {{ $sHealth['meta']['color'] }}"></i>
                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded {{ $sHealth['condition_class'] }} border">
                                                {{ $sHealth['condition_label'] }}
                                            </span>
                                        </div>
                                        <div class="text-[11px] font-bold text-[#111827] truncate">{{ $sHealth['meta']['label'] }}</div>
                                    </div>
                                    <div class="mt-2 pt-1.5 border-t border-slate-100 flex items-baseline justify-between text-[10px]">
                                        <span class="text-[#64748B]">Nilai:</span>
                                        <span class="font-semibold text-[#111827]">
                                            {{ $sHealth['current_value'] !== null ? number_format($sHealth['current_value'], 2) . ($sHealth['meta']['unit'] ? ' '.$sHealth['meta']['unit'] : '') : '--' }}
                                        </span>
                                    </div>
                                    <div class="text-[9px] text-[#94A3B8] font-mono mt-0.5 truncate">
                                        ofs: {{ $sHealth['offset'] >= 0 ? '+'.$sHealth['offset'] : $sHealth['offset'] }}
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Tab Selection --}}
                <div class="px-5 sm:px-6 pt-4 border-b border-[#E5E7EB] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <button type="button" @click="activeTab = 'remote'"
                            :class="activeTab === 'remote' ? 'border-violet-600 text-violet-700 bg-violet-50/70 font-bold' : 'border-transparent text-[#64748B] hover:text-[#111827] hover:bg-slate-50 font-medium'"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl border-b-2 text-xs sm:text-sm transition">
                            <i class="fa-solid fa-bolt-lightning text-amber-500"></i> Kalibrasi Cepat 1-Titik (Jarak Jauh)
                        </button>
                        <button type="button" @click="activeTab = 'manual'"
                            :class="activeTab === 'manual' ? 'border-violet-600 text-violet-700 bg-violet-50/70 font-bold' : 'border-transparent text-[#64748B] hover:text-[#111827] hover:bg-slate-50 font-medium'"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl border-b-2 text-xs sm:text-sm transition">
                            <i class="fa-solid fa-sliders text-slate-500"></i> Kalibrasi Manual Lengkap (Slope & Offset)
                        </button>
                    </div>
                    <button type="button" @click="resetModalOpen = true"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:text-red-600 hover:border-red-200 hover:bg-red-50 text-xs font-semibold transition">
                        <i class="fa-solid fa-arrow-rotate-left"></i> Reset ke Default Pabrik
                    </button>
                </div>

                {{-- TAB 1: REMOTE 1-POINT CALIBRATION --}}
                <div x-show="activeTab === 'remote'" class="p-5 sm:p-6">
                    <form method="POST" action="{{ route('devices.calibration.remote', $device) }}">
                        @csrf
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                            {{-- Kolom Kiri: Pemilihan Sensor & Parameter --}}
                            <div class="lg:col-span-7 space-y-4">
                                <div class="bg-[#FAFBFC] border border-[#E5E7EB] p-4 rounded-xl">
                                    <label for="remote-field-select" class="block text-xs font-bold text-[#374151] mb-1.5">
                                        1. Pilih Sensor yang Dikalibrasi
                                    </label>
                                    <select id="remote-field-select" name="field" x-model="selectedField"
                                        class="w-full rounded-lg border border-[#D1D5DB] px-3 py-2 text-sm font-semibold text-[#111827] focus:ring-violet-500 focus:border-violet-500">
                                        @foreach(App\Services\SensorCalibrationService::FIELD_META as $fKey => $meta)
                                            <option value="{{ $fKey }}">{{ $meta['label'] }} {{ $meta['unit'] ? "({$meta['unit']})" : "" }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-[11px] text-[#64748B] mt-1.5">
                                        Hanya sensor ini yang akan dihitung offset barunya. Kalibrasi sensor lainnya tetap dipertahankan.
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    {{-- Nilai Aktual / Standar Lab --}}
                                    <div class="bg-violet-50/50 border border-violet-200 p-4 rounded-xl">
                                        <label for="ref-value-input" class="block text-xs font-bold text-violet-900 mb-1">
                                            2. Nilai Acuan / Hasil Ukur Lab <span class="text-red-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <input id="ref-value-input" name="reference_value" type="number" step="0.000001" x-model="refValue" required
                                                placeholder="Misal: 7.20"
                                                class="w-full rounded-lg border border-violet-300 bg-white px-3 py-2 text-base font-bold text-violet-900 focus:ring-violet-500 focus:border-violet-500">
                                            <span class="absolute right-3 top-2.5 text-xs font-semibold text-violet-600" x-text="currentSensor?.meta?.unit || ''"></span>
                                        </div>
                                        <p class="text-[11px] text-violet-700 mt-1.5">
                                            Nilai standar hasil pengukuran sampel air menggunakan alat lab terpercaya.
                                        </p>
                                    </div>

                                    {{-- Nilai yang Terbaca Saat Ini --}}
                                    <div class="bg-[#FAFBFC] border border-[#E5E7EB] p-4 rounded-xl">
                                        <label for="current-value-input" class="block text-xs font-bold text-[#374151] mb-1">
                                            3. Nilai Pembacaan Sensor Danau
                                        </label>
                                        <div class="relative">
                                            <input id="current-value-input" name="current_value" type="number" step="0.000001" x-model="customCurrent"
                                                :placeholder="effectiveCurrentValue"
                                                class="w-full rounded-lg border border-[#D1D5DB] px-3 py-2 text-sm font-semibold text-[#111827]">
                                            <span class="absolute right-3 top-2 text-xs font-semibold text-[#64748B]" x-text="currentSensor?.meta?.unit || ''"></span>
                                        </div>
                                        <p class="text-[11px] text-[#64748B] mt-1.5">
                                            Otomatis mengambil data telemetri danau terbaru (<span class="font-bold text-[#111827]" x-text="effectiveCurrentValue"></span>). Ubah jika ingin mengoreksi pembacaan pada sampel jam tertentu.
                                        </p>
                                    </div>
                                </div>

                                {{-- Pilihan Waktu Kalibrasi (Real-Time vs Terjadwal) --}}
                                <div class="bg-[#FAFBFC] border border-[#E5E7EB] p-4 rounded-xl">
                                    <label class="block text-xs font-bold text-[#374151] mb-2">4. Waktu Efektif Kalibrasi</label>
                                    <div class="flex flex-wrap items-center gap-4 mb-3 text-xs">
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="radio" name="_apply_mode" value="now" x-model="applyMode"
                                                @change="scheduledTime = '{{ now()->format('Y-m-d\TH:i') }}'" class="text-violet-600 focus:ring-violet-500">
                                            <span class="font-semibold text-[#111827]">Terapkan Sekarang (Real-Time)</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="radio" name="_apply_mode" value="scheduled" x-model="applyMode" class="text-violet-600 focus:ring-violet-500">
                                            <span class="font-semibold text-[#111827]">Jadwalkan Waktu Tertentu</span>
                                        </label>
                                    </div>
                                    <div x-show="applyMode === 'scheduled'" class="pt-2 border-t border-slate-200">
                                        <label for="scheduled-at" class="block text-[11px] font-semibold text-[#64748B] mb-1">Pilih Tanggal & Waktu Aktif Kalibrasi:</label>
                                        <input id="scheduled-at" name="calibrated_at" type="datetime-local" x-model="scheduledTime" required
                                            class="w-full sm:w-72 rounded-lg border border-[#D1D5DB] px-3 py-2 text-sm text-[#111827]">
                                        <p class="text-[11px] text-sky-700 mt-1">Kalibrasi ini akan otomatis aktif saat waktu tersebut tercapai.</p>
                                    </div>
                                    <input x-show="applyMode === 'now'" type="hidden" name="calibrated_at" :value="applyMode === 'now' ? '{{ now()->toDateTimeString() }}' : scheduledTime">
                                </div>

                                {{-- Catatan Kalibrasi --}}
                                <div>
                                    <label for="remote-notes" class="block text-xs font-bold text-[#374151] mb-1">Catatan Kalibrasi (Opsional)</label>
                                    <input id="remote-notes" name="notes" type="text" maxlength="1000"
                                        placeholder="Contoh: Kalibrasi sampel air danau titik utara pk 08:30 menggunakan pH meter Milwaukee"
                                        class="w-full rounded-lg border border-[#D1D5DB] px-3 py-2 text-sm">
                                </div>

                                {{-- Hidden Slope --}}
                                <input type="hidden" name="slope" :value="slopeValue">
                            </div>

                            {{-- Kolom Kanan: Live Calculation & Preview Box --}}
                            <div class="lg:col-span-5 flex flex-col justify-between bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-2xl p-5 shadow-lg">
                                <div>
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-700">
                                        <div class="flex items-center gap-2">
                                            <span class="w-8 h-8 rounded-lg bg-violet-500/20 text-violet-400 flex items-center justify-center">
                                                <i class="fa-solid fa-calculator"></i>
                                            </span>
                                            <span class="text-xs font-bold uppercase tracking-wider text-slate-300">Live Preview Koreksi</span>
                                        </div>
                                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-800 text-emerald-400 border border-slate-700">1-Point Auto</span>
                                    </div>

                                    <div class="mt-4 space-y-3 text-xs">
                                        <div class="flex justify-between items-center text-slate-300">
                                            <span>Parameter Terpilih:</span>
                                            <span class="font-bold text-white text-sm" x-text="currentSensor?.meta?.label || selectedField"></span>
                                        </div>
                                        <div class="flex justify-between items-center text-slate-300">
                                            <span>Pembacaan Sensor:</span>
                                            <span class="font-mono text-slate-200" x-text="effectiveCurrentValue"></span>
                                        </div>
                                        <div class="flex justify-between items-center text-slate-300">
                                            <span>Target Nilai Acuan Lab:</span>
                                            <span class="font-mono font-bold text-amber-300" x-text="refValue !== '' ? refValue : '—'"></span>
                                        </div>
                                        <div class="flex justify-between items-center text-slate-300">
                                            <span>Slope Terpasang:</span>
                                            <span class="font-mono text-slate-300" x-text="slopeValue"></span>
                                        </div>
                                        <div class="pt-3 border-t border-slate-700">
                                            <div class="text-[11px] text-slate-400 mb-1">Offset Koreksi yang Dihitung:</div>
                                            <div class="flex items-baseline gap-2">
                                                <span class="text-2xl font-bold font-mono tracking-tight"
                                                    :class="calculatedOffset !== null ? (calculatedOffset >= 0 ? 'text-emerald-400' : 'text-amber-400') : 'text-slate-500'"
                                                    x-text="calculatedOffset !== null ? (calculatedOffset >= 0 ? '+' + calculatedOffset : calculatedOffset) : 'Menunggu input...'">
                                                </span>
                                                <span class="text-xs text-slate-400 font-mono" x-text="currentSensor?.meta?.unit"></span>
                                            </div>
                                            <p class="text-[10px] text-slate-400 mt-1">
                                                Rumus: <span class="font-mono text-slate-300">Offset = Target - (Sensor × Slope)</span>
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-6 pt-4 border-t border-slate-700">
                                    <button type="submit" :disabled="!refValue"
                                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-violet-600 hover:bg-violet-500 disabled:opacity-40 disabled:cursor-not-allowed text-white px-4 py-3 text-sm font-bold shadow-lg shadow-violet-900/40 transition">
                                        <i class="fa-solid fa-satellite-dish"></i> Terapkan Kalibrasi Jarak Jauh
                                    </button>
                                    <p class="text-[10px] text-center text-slate-400 mt-2">
                                        Koreksi ini langsung diterapkan pada seluruh data telemetri yang masuk berikutnya.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- TAB 2: MANUAL FULL MATRIX CALIBRATION (ORIGINAL / ADVANCED) --}}
                <div x-show="activeTab === 'manual'" class="p-5 sm:p-6" style="display: none;">
                    <form method="POST" action="{{ route('devices.calibration.store', $device) }}">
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
                        <div class="mb-3">
                            <h3 class="text-sm font-bold text-[#111827]">Pengaturan Matrix Slope & Offset (7 Parameter)</h3>
                            <p class="text-xs text-[#64748B]">Mode manual bagi teknisi lab untuk menentukan koefisien linear secara langsung.</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            @foreach($calibrationLabels as $field => $meta)
                                @php $setting = $activeCalibration?->settings[$field] ?? ['slope' => 1, 'offset' => 0]; @endphp
                                <div class="rounded-xl border border-[#E5E7EB] bg-[#FAFBFC] p-3">
                                    <label class="block text-xs font-bold text-[#374151] mb-2">{{ $meta['label'] }} @if($meta['unit'])<span class="font-normal text-[#64748B]">({{ $meta['unit'] }})</span>@endif</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label for="{{ $field }}-slope" class="block text-[10px] uppercase tracking-wide text-[#64748B] mb-1">Slope</label>
                                            <input id="{{ $field }}-slope" name="settings[{{ $field }}][slope]" type="number" step="0.000001" min="0.000001" max="10" value="{{ old("settings.{$field}.slope", $setting['slope']) }}" required class="w-full rounded-lg border border-[#D1D5DB] px-2.5 py-2 text-sm">
                                        </div>
                                        <div>
                                            <label for="{{ $field }}-offset" class="block text-[10px] uppercase tracking-wide text-[#64748B] mb-1">Offset</label>
                                            <input id="{{ $field }}-offset" name="settings[{{ $field }}][offset]" type="number" step="0.000001" min="-10000" max="10000" value="{{ old("settings.{$field}.offset", $setting['offset']) }}" required class="w-full rounded-lg border border-[#D1D5DB] px-2.5 py-2 text-sm">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4">
                            <div class="md:col-span-2">
                                <label for="calibration-notes" class="block text-xs font-bold text-[#374151] mb-1.5">Catatan kalibrasi</label>
                                <input id="calibration-notes" name="notes" type="text" maxlength="1000" value="{{ old('notes') }}" placeholder="Contoh: Kalibrasi multi-titik larutan buffer pH 4.01, 7.00, 10.01 di lab" class="w-full rounded-lg border border-[#D1D5DB] px-3 py-2.5 text-sm">
                            </div>
                            <div>
                                <label for="calibrated-at" class="block text-xs font-bold text-[#374151] mb-1.5">Tanggal kalibrasi</label>
                                <input id="calibrated-at" name="calibrated_at" type="date" value="{{ old('calibrated_at', now()->format('Y-m-d')) }}" required class="w-full rounded-lg border border-[#D1D5DB] px-3 py-2.5 text-sm">
                            </div>
                        </div>
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs text-[#64748B]">Rumus: nilai hasil = nilai raw × slope + offset. Gunakan slope 1 dan offset 0 untuk sensor tanpa koreksi.</p>
                            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-violet-600 hover:bg-violet-700 text-white px-4 py-2.5 text-sm font-bold transition">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan Matrix Kalibrasi
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Riwayat Kalibrasi Terakhir --}}
                @if($calibrations->count() > 0)
                    <div class="px-5 sm:px-6 py-4 bg-slate-50/70 border-t border-[#E5E7EB]">
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Riwayat Log Kalibrasi Terakhir</span>
                            <span class="text-[11px] text-[#64748B]">{{ $calibrations->count() }} catatan tersimpan</span>
                        </div>
                        <div class="space-y-2">
                            @foreach($calibrations->take(4) as $cal)
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2.5 rounded-xl bg-white border border-[#E5E7EB] text-xs">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-6 h-6 rounded-md {{ $cal->deactivated_at ? 'bg-slate-100 text-slate-500' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center text-[10px]">
                                            <i class="fa-solid {{ $cal->deactivated_at ? 'fa-clock-rotate-left' : 'fa-check' }}"></i>
                                        </span>
                                        <div>
                                            <span class="font-bold text-[#111827]">{{ $cal->calibrated_at->format('d M Y H:i') }}</span>
                                            @if(!$cal->deactivated_at)
                                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 ml-1">Aktif Saat Ini</span>
                                            @else
                                                <span class="text-[10px] text-slate-500 ml-1">Selesai pada {{ $cal->deactivated_at->format('d M Y H:i') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-[#64748B] truncate max-w-md">
                                        {{ $cal->notes ?: 'Kalibrasi tanpa catatan' }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Modal Konfirmasi Reset Default Pabrik --}}
                <div x-show="resetModalOpen" class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4" style="display: none;">
                    <div class="relative w-full max-w-md bg-white rounded-2xl p-6 shadow-2xl border border-slate-200">
                        <div class="flex items-center gap-3 text-amber-600 mb-3">
                            <span class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center text-lg">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                            </span>
                            <h3 class="text-base font-bold text-slate-900">Reset ke Default Pabrik?</h3>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed mb-4">
                            Tindakan ini akan menonaktifkan kalibrasi aktif saat ini dan mengembalikan seluruh slope ke <span class="font-mono font-bold">1.0</span> serta offset ke <span class="font-mono font-bold">0.0</span>. Data telemetri berikutnya akan menggunakan nilai mentah tanpa penyesuaian digital.
                        </p>
                        <form method="POST" action="{{ route('devices.calibration.reset', $device) }}" class="flex items-center justify-end gap-2">
                            @csrf
                            <button type="button" @click="resetModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition">
                                Ya, Reset Kalibrasi
                            </button>
                        </form>
                    </div>
                </div>
            </section>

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
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="trend-meta-card">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-200 block">{{ __('ui.wqi_title') }}</span>
                            <strong class="text-sm sm:text-base font-extrabold text-white mt-0.5 block">
                                {{ $deviceWqi['has_data'] ? $deviceWqi['wqi'] . '/100' : '--' }}
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full ml-1 inline-block {{ $deviceWqi['badge_class'] }}">
                                    {{ $deviceWqi['category_label'] }}
                                </span>
                            </strong>
                        </div>
                        <div class="trend-meta-card">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-rose-200 block">{{ __('ui.toxicity_index') }}</span>
                            <strong class="text-sm sm:text-base font-extrabold text-white mt-0.5 block">
                                {{ $deviceWqi['has_data'] ? $deviceWqi['toxicity_score'] . '/100' : '--' }}
                            </strong>
                        </div>
                        <div class="trend-meta-card">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-200 block">{{ __('ui.last_sync') }}</span>
                            <strong class="text-sm sm:text-base font-extrabold text-white mt-0.5 block">{{ $latestSync }}</strong>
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
                        <div class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->water_temperature, 1) }} <small class="text-base text-[#64748B] font-semibold">°C</small></div>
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
                        <div class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->ph, 1) }}</div>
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
                        <div class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->dissolved_oxygen, 1) }} <small class="text-base text-[#64748B] font-semibold">mg/L</small></div>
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
                        <div class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->turbidity_ntu, 1) }} <small class="text-base text-[#64748B] font-semibold">NTU</small></div>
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
                        <div class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->ec_s_m, 4) }} <small class="text-base text-[#64748B] font-semibold">us/m</small></div>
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
                        <div class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->tds_ppm, 0) }} <small class="text-base text-[#64748B] font-semibold">ppm</small></div>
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
                        <div class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->tds_ec_mod, 1) }} <small class="text-base text-[#64748B] font-semibold">mg/L</small></div>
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
                        <div class="text-3xl font-extrabold text-[#111827] mt-1">{{ $formatMetric($latestChartPoint?->orp_mv, 0) }} <small class="text-base text-[#64748B] font-semibold">mV</small></div>
                        <p class="text-xs text-[#64748B] mt-1">{{ __('ui.hint_orp') }}</p>
                        <div class="relative h-[140px] mt-3">
                            <canvas id="orpChart"></canvas>
                        </div>
                    </article>
                </div>
            </section>

            {{-- 4. TIME FILTER --}}
            <div class="flex items-center justify-between gap-4 mb-4">
                <form method="GET" action="{{ route('devices.show', $device->id) }}" class="flex items-center gap-2">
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
                            <strong class="text-2xl font-extrabold text-[#111827] block">{{ number_format($rowCount, 0, ',', '.') }}</strong>
                            <span class="text-xs text-[#6B7280] font-medium block mt-0.5">{{ __('ui.total_sensor_data') }}</span>
                        </div>
                        <div class="sensor-summary-card">
                            <strong class="text-base font-extrabold text-[#111827] block">{{ $latestSync }}</strong>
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
                <div class="space-y-3">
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
        function safeNum(value) {
            return value == null ? null : parseFloat(value);
        }

        function buildLineChart(config) {
            const canvas = document.getElementById(config.id);
            if (!canvas) return;

            const ctx = canvas.getContext('2d');
            const gradient = ctx.createLinearGradient(0, 0, 0, canvas.clientHeight || 180);
            gradient.addColorStop(0, config.fillTop);
            gradient.addColorStop(1, config.fillBottom);

            new Chart(ctx, {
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
        }

        const labelsBasic = @json($chartLama->pluck('reading_time')->map(fn($t) => \Carbon\Carbon::parse($t)->format('H:i')));
        const tempData = @json($chartLama->pluck('water_temperature'));
        const phData = @json($chartLama->pluck('ph'));
        const doData = @json($chartLama->pluck('dissolved_oxygen'));

        const labelsQuality = @json($chartBaru->pluck('reading_time')->map(fn($t) => \Carbon\Carbon::parse($t)->format('H:i')));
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
    </script>
</x-app-layout>