<x-app-layout>
    <x-slot name="title">{{ __('navigation.dashboard') }} — Real-Time IoT Water Telemetry</x-slot>
    @php
        $timestampOf = function ($reading) {
            return $reading?->reading_time ?? $reading?->created_at;
        };

        $thresholds = [
            'water_temperature' => ['min' => 20, 'max' => 30],
            'ph' => ['min' => 6.5, 'max' => 8.5],
            'dissolved_oxygen' => ['min' => 5],
            'turbidity_ntu' => ['max' => 5],
            'ec_s_m' => ['max' => 0.005],
            'tds_ppm' => ['max' => 500],
            'orp_mv' => ['min' => 100, 'max' => 500],
        ];

        $formatMetric = function ($value, $decimals = 1, $suffix = '') {
            if ($value === null) {
                return '--';
            }

            $formatted = number_format((float) $value, $decimals);
            $formatted = rtrim(rtrim($formatted, '0'), '.');

            return $formatted.$suffix;
        };

        $evaluateReading = function ($reading) use ($thresholds) {
            if (! $reading) {
                return [
                    'label' => __('ui.no_data_yet'),
                    'tone' => 'muted',
                    'score' => 0,
                    'issues' => [],
                ];
            }

            $issues = [];

            if ($reading->water_temperature !== null &&
                ($reading->water_temperature < $thresholds['water_temperature']['min'] ||
                    $reading->water_temperature > $thresholds['water_temperature']['max'])) {
                $issues[] = __('ui.water_temp');
            }

            if ($reading->ph !== null &&
                ($reading->ph < $thresholds['ph']['min'] || $reading->ph > $thresholds['ph']['max'])) {
                $issues[] = 'pH';
            }

            if ($reading->dissolved_oxygen !== null &&
                $reading->dissolved_oxygen < $thresholds['dissolved_oxygen']['min']) {
                $issues[] = 'DO';
            }

            if ($reading->turbidity_ntu !== null &&
                $reading->turbidity_ntu > $thresholds['turbidity_ntu']['max']) {
                $issues[] = 'Turbidity';
            }

            if ($reading->ec_s_m !== null && $reading->ec_s_m > $thresholds['ec_s_m']['max']) {
                $issues[] = 'EC';
            }

            if ($reading->tds_ppm !== null && $reading->tds_ppm > $thresholds['tds_ppm']['max']) {
                $issues[] = 'TDS';
            }

            if ($reading->orp_mv !== null &&
                ($reading->orp_mv < $thresholds['orp_mv']['min'] ||
                    $reading->orp_mv > $thresholds['orp_mv']['max'])) {
                $issues[] = 'ORP';
            }

            $riskScore = (int) round((float) ($reading->risk_level ?? 0) * 100);
            $healthScore = max(12, 100 - (count($issues) * 18) - (int) round($riskScore * 0.35));

            if (count($issues) === 0 && $riskScore < 35) {
                $label = __('ui.status_optimal');
                $tone = 'good';
            } elseif (count($issues) <= 2 && $riskScore < 70) {
                $label = __('ui.status_attention');
                $tone = 'watch';
            } else {
                $label = __('ui.status_critical');
                $tone = 'risk';
            }

            return [
                'label' => $label,
                'tone' => $tone,
                'score' => $healthScore,
                'issues' => $issues,
            ];
        };

        $deviceCards = $devices->map(function ($device) use ($timestampOf, $evaluateReading) {
            $reading = $device->readings->sortByDesc(function ($item) use ($timestampOf) {
                return optional($timestampOf($item))->timestamp ?? 0;
            })->first();

            $wqiEval = \App\Services\WaterQualityCalculator::evaluate($reading);

            return [
                'device' => $device,
                'reading' => $reading,
                'status' => $evaluateReading($reading),
                'wqi' => $wqiEval,
                'timestamp' => $timestampOf($reading),
            ];
        })->values();

        $liveDeviceCards = $deviceCards->filter(fn ($card) => $card['reading'] !== null)->values();

        $primaryCard = $liveDeviceCards->sortByDesc(function ($card) {
            return optional($card['timestamp'])->timestamp ?? 0;
        })->first();

        $primaryEditPayload = $primaryCard ? [
            'id' => $primaryCard['device']->id,
            'name' => $primaryCard['device']->name,
            'device_code' => $primaryCard['device']->device_code,
            'location' => $primaryCard['device']->location,
            'description' => $primaryCard['device']->description,
        ] : null;

        $deviceCount = $deviceCards->count();
        $liveDevicesCount = $liveDeviceCards->count();
        $stableDevicesCount = $liveDeviceCards->filter(fn ($card) => $card['status']['tone'] === 'good')->count();
        $issueCount = $liveDeviceCards->sum(fn ($card) => count($card['status']['issues']));

        $avgPhRaw = $liveDeviceCards
            ->filter(fn ($card) => $card['reading']->ph !== null)
            ->avg(fn ($card) => $card['reading']->ph);

        $avgDoRaw = $liveDeviceCards
            ->filter(fn ($card) => $card['reading']->dissolved_oxygen !== null)
            ->avg(fn ($card) => $card['reading']->dissolved_oxygen);

        $avgTempRaw = $liveDeviceCards
            ->filter(fn ($card) => $card['reading']->water_temperature !== null)
            ->avg(fn ($card) => $card['reading']->water_temperature);

        $avgRiskRaw = $liveDeviceCards
            ->filter(fn ($card) => $card['reading']->risk_level !== null)
            ->avg(fn ($card) => $card['reading']->risk_level * 100);

        $latestOverall = $latestReadings->getCollection()->first();
        $latestOverallTime = $latestOverall ? $timestampOf($latestOverall) : null;
        $latestOverallStatus = $latestOverall ? $evaluateReading($latestOverall) : null;
        $lastSync = $latestOverallTime ? $latestOverallTime->diffForHumans() : __('ui.no_sync');

        if ($liveDevicesCount === 0) {
            $farmTone = 'muted';
            $farmStatus = __('ui.farm_waiting_status');
            $farmMessage = __('ui.farm_waiting_msg');
        } elseif ($stableDevicesCount === $liveDevicesCount) {
            $farmTone = 'good';
            $farmStatus = __('ui.farm_stable_status');
            $farmMessage = __('ui.farm_stable_msg');
        } elseif ($stableDevicesCount >= max(1, (int) ceil($liveDevicesCount / 2))) {
            $farmTone = 'watch';
            $farmStatus = __('ui.farm_watch_status');
            $farmMessage = __('ui.farm_watch_msg');
        } else {
            $farmTone = 'risk';
            $farmStatus = __('ui.farm_risk_status');
            $farmMessage = __('ui.farm_risk_msg');
        }

        $activePeriod = $period ?? '1h';
        $trendLabelFormat = $activePeriod === '1h' ? 'H:i' : 'd M H:i';

        $trendLabels = $trendReadings
            ->map(fn ($reading) => optional($reading->reading_time)->format($trendLabelFormat))
            ->values();

        $trendTemperature = $trendReadings
            ->map(fn ($reading) => $reading->water_temperature !== null ? round($reading->water_temperature, 2) : null)
            ->values();

        $trendPh = $trendReadings
            ->map(fn ($reading) => $reading->ph !== null ? round($reading->ph, 2) : null)
            ->values();

        $trendOxygen = $trendReadings
            ->map(fn ($reading) => $reading->dissolved_oxygen !== null ? round($reading->dissolved_oxygen, 2) : null)
            ->values();

        $toneClass = function ($tone) {
            return match ($tone) {
                'good' => 'aq-pill-good',
                'watch' => 'aq-pill-watch',
                'risk' => 'aq-pill-risk',
                default => 'aq-pill-muted',
            };
        };
    @endphp

    <style>
        .aq-page {
            --aq-ink: #111827;
            --aq-muted: #4B5563;
            --aq-border: #E5E7EB;
            --aq-primary: #0AB600;
            --aq-primary-deep: #065F00;
            --aq-accent: #10B981;
            --aq-soft: #FFFFFF;
            --aq-card: #FFFFFF;
            --aq-good: #0AB600;
            --aq-watch: #F59E0B;
            --aq-risk: #EF4444;
            --aq-shadow: none;
            padding: 32px 24px 64px;
            background: #F8F9FA;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }

        @media (max-width: 640px) {
            .aq-page {
                padding: 20px 16px 48px;
            }
        }

        .aq-shell {
            position: relative;
            max-width: 1280px;
            width: 100%;
            margin: 0 auto;
        }

        .aq-page a,
        .aq-page button,
        .aq-page input,
        .aq-page textarea,
        .aq-page select {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }

        .aq-flash,
        .aq-hero,
        .aq-metrics,
        .aq-main-grid,
        .aq-bottom-grid,
        .aq-modal-card {
            position: relative;
            z-index: 1;
        }

        .aq-flash {
            margin-bottom: 18px;
            padding: 14px 18px;
            border-radius: 16px;
            border: 1px solid #BBEABE;
            background: #E8F8E8;
            color: #065F00;
            box-shadow: none;
        }

        .aq-hero {
            display: grid;
            grid-template-columns: minmax(0, 1.55fr) minmax(300px, 0.9fr);
            gap: 24px;
            padding: 32px;
            border-radius: 24px;
            overflow: hidden;
            color: #fff;
            background: linear-gradient(135deg, #0F1A12 0%, #132A18 50%, #0B4514 100%);
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: none;
            animation: aq-rise 0.7s ease both;
        }

        .aq-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background:
                linear-gradient(135deg, rgba(15, 26, 18, 0.6) 0%, rgba(19, 42, 24, 0.4) 52%, rgba(11, 69, 20, 0.3) 100%),
                radial-gradient(circle at top left, rgba(255, 255, 255, 0.12), transparent 24%);
            z-index: 1;
            pointer-events: none;
        }

        .aq-hero::after {
            content: "";
            position: absolute;
            inset: auto -12% -48% auto;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            z-index: 1;
            pointer-events: none;
        }

        .aq-hero-video {
            position: absolute;
            inset: 0;
            z-index: 0;
            pointer-events: none;
        }

        .aq-hero-video video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            opacity: 0.85;
            filter: saturate(1.05) contrast(1.04) brightness(0.92);
            transform: scale(1.02);
        }

        .aq-hero-copy,
        .aq-hero-aside {
            position: relative;
            z-index: 2;
        }

        .aq-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 14px;
            border-radius: 999px;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            font-size: 11px;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.15);
            color: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .aq-eyebrow::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: #0AB600;
            box-shadow: 0 0 0 4px rgba(10, 182, 0, 0.3);
        }

        .aq-hero h1 {
            margin: 18px 0 14px;
            max-width: 12ch;
            font-size: clamp(2.2rem, 4vw, 3.8rem);
            line-height: 0.95;
            letter-spacing: -0.04em;
            font-weight: 800;
        }

        .aq-hero p {
            max-width: 62ch;
            margin: 0;
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.96rem;
            line-height: 1.7;
        }

        .aq-hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 26px;
        }

        .aq-btn,
        .aq-btn-inline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border-radius: 999px;
            padding: 11px 18px;
            font-size: 0.92rem;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: none;
        }

        .aq-btn:hover,
        .aq-btn-inline:hover,
        .aq-device-action:hover,
        .aq-device-delete:hover,
        .aq-modal-close:hover,
        .aq-modal-submit:hover {
            transform: translateY(-1px);
        }

        .aq-btn-primary {
            background: #0AB600;
            color: #FFFFFF;
            border: 1px solid #0AB600;
        }

        .aq-btn-primary:hover {
            background: #089A00;
            border-color: #089A00;
            color: #FFFFFF;
        }

        .aq-btn-secondary {
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.1);
        }

        .aq-btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
        }

        .aq-hero-aside {
            display: grid;
            gap: 16px;
            align-content: start;
        }

        .aq-status-banner,
        .aq-mini-stat {
            padding: 18px 18px 20px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
        }

        .aq-status-banner strong {
            display: block;
            margin-top: 6px;
            font-size: 1.45rem;
            letter-spacing: -0.03em;
        }

        .aq-status-banner p,
        .aq-mini-stat p {
            margin: 8px 0 0;
            color: rgba(255, 255, 255, 0.85);
            line-height: 1.6;
            font-size: 0.9rem;
        }

        .aq-status-label,
        .aq-mini-stat span {
            display: block;
            color: rgba(255, 255, 255, 0.75);
            font-size: 0.74rem;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            font-weight: 700;
        }

        .aq-hero-mini-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .aq-mini-stat strong {
            display: block;
            margin-top: 6px;
            font-size: 1.55rem;
            letter-spacing: -0.04em;
        }

        .aq-metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
            margin-top: 28px;
            margin-bottom: 32px;
        }

        .aq-metric-card,
        .aq-panel,
        .aq-device-card {
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            box-shadow: none;
            border-radius: 20px;
        }

        .aq-metric-card {
            padding: 22px;
            animation: aq-rise 0.7s ease both;
        }

        .aq-metric-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: var(--aq-muted);
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.02em;
        }

        .aq-metric-value {
            margin-top: 14px;
            font-size: clamp(1.8rem, 3vw, 2.6rem);
            line-height: 1;
            letter-spacing: -0.04em;
            color: var(--aq-ink);
            font-weight: 800;
        }

        .aq-metric-foot {
            margin-top: 12px;
            color: var(--aq-muted);
            font-size: 0.88rem;
            line-height: 1.5;
        }

        .aq-main-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.55fr) minmax(320px, 0.85fr);
            gap: 20px;
            margin-top: 20px;
        }

        .aq-bottom-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(320px, 0.9fr);
            gap: 20px;
            margin-top: 20px;
        }

        .aq-panel {
            padding: 24px;
            animation: aq-rise 0.78s ease both;
        }

        .aq-panel-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 20px;
        }

        .aq-panel-header h2,
        .aq-panel-header h3 {
            margin: 0;
            color: var(--aq-ink);
            font-size: 1.3rem;
            letter-spacing: -0.03em;
            font-weight: 800;
        }

        .aq-panel-header p {
            margin: 4px 0 0;
            color: var(--aq-muted);
            line-height: 1.5;
            font-size: 0.9rem;
        }

        .aq-overview-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(320px, 0.95fr);
            gap: 18px;
        }

        .aq-pond-stage,
        .aq-chart-card,
        .aq-focus-card {
            border-radius: 20px;
            border: 1px solid var(--aq-border);
        }

        .aq-pond-stage {
            position: relative;
            overflow: hidden;
            padding: 24px;
            min-height: 320px;
            background: linear-gradient(160deg, #FFFFFF 0%, #F4FAF5 64%, #E8F8EC 100%);
            animation: aq-stage-float 4.8s ease-in-out infinite;
        }

        .aq-pond-stage::before,
        .aq-pond-stage::after {
            content: "";
            position: absolute;
            inset: auto -10% 14% auto;
            height: 108px;
            width: 140%;
            border-radius: 999px;
            background: rgba(10, 182, 0, 0.05);
            animation: aq-water-drift 9s ease-in-out infinite;
            opacity: 0.9;
        }

        .aq-pond-stage::after {
            bottom: -2%;
            right: -18%;
            background: rgba(16, 185, 129, 0.08);
            transform: rotate(-4deg);
            animation-duration: 12s;
            animation-direction: reverse;
            opacity: 1;
        }

        .aq-stage-top {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
        }

        .aq-stage-title {
            margin: 10px 0 0;
            font-size: 1.4rem;
            color: var(--aq-ink);
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .aq-stage-subtitle {
            margin: 4px 0 0;
            color: var(--aq-muted);
            line-height: 1.6;
            max-width: 42ch;
            font-size: 0.9rem;
        }

        .aq-chip-row,
        .aq-readout-grid,
        .aq-focus-stats,
        .aq-activity-grid {
            display: grid;
            gap: 12px;
        }

        .aq-chip-row {
            position: relative;
            z-index: 1;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            margin-top: 22px;
        }

        .aq-chip {
            padding: 14px 16px;
            border-radius: 16px;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            box-shadow: none;
        }

        .aq-chip span {
            display: block;
            color: var(--aq-muted);
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .aq-chip strong {
            display: block;
            margin-top: 6px;
            color: var(--aq-ink);
            font-size: 1.25rem;
            letter-spacing: -0.03em;
        }

        .aq-readout-grid {
            position: relative;
            z-index: 1;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            margin-top: 22px;
        }

        .aq-readout {
            padding: 16px;
            border-radius: 16px;
            background: #0F1A12;
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: none;
        }

        .aq-readout span {
            display: block;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .aq-readout strong {
            display: block;
            margin-top: 6px;
            font-size: 1.25rem;
            letter-spacing: -0.03em;
        }

        .aq-chart-card {
            position: relative;
            overflow: hidden;
            padding: 18px 20px 20px;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
        }

        .aq-chart-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .aq-chart-meta span {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--aq-muted);
            font-size: 0.84rem;
            font-weight: 700;
        }

        .aq-chart-meta span::before {
            content: "";
            width: 10px;
            height: 10px;
            border-radius: 999px;
        }

        .aq-chart-meta .aq-temp::before {
            background: #0AB600;
        }

        .aq-chart-meta .aq-ph::before {
            background: #0284C7;
        }

        .aq-chart-meta .aq-do::before {
            background: #10B981;
        }

        .aq-chart-box {
            height: 260px;
        }

        .aq-focus-card {
            padding: 24px;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
        }

        .aq-focus-empty {
            display: grid;
            place-items: center;
            min-height: 320px;
            text-align: center;
            color: var(--aq-muted);
            line-height: 1.7;
        }

        .aq-focus-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }

        .aq-focus-device {
            margin: 4px 0 0;
            color: var(--aq-muted);
            line-height: 1.5;
            font-size: 0.88rem;
        }

        .aq-gauge {
            position: relative;
            display: grid;
            place-items: center;
            width: 200px;
            height: 200px;
            margin: 22px auto 18px;
            border-radius: 50%;
            background:
                radial-gradient(circle at center, #ffffff 0 44%, transparent 45%),
                conic-gradient(#0AB600 0deg, #10B981 calc(var(--aq-score) * 1deg), #E5E7EB 0deg);
            box-shadow: none;
            border: 1px solid #E5E7EB;
            animation: aq-gauge-float 4.2s ease-in-out infinite;
        }

        .aq-gauge::before {
            content: "";
            position: absolute;
            inset: -10px;
            border-radius: 50%;
            border: 2px solid rgba(10, 182, 0, 0.2);
            opacity: 0.8;
            animation: aq-gauge-pulse 2.4s ease-in-out infinite;
        }

        .aq-gauge::after {
            content: "";
            position: absolute;
            inset: 22px;
            border-radius: 50%;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
        }

        .aq-gauge-inner {
            position: relative;
            z-index: 1;
            text-align: center;
        }

        .aq-gauge-inner span {
            display: block;
            color: var(--aq-muted);
            text-transform: uppercase;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.08em;
        }

        .aq-gauge-inner strong {
            display: block;
            margin-top: 6px;
            color: var(--aq-ink);
            font-size: 2.4rem;
            line-height: 1;
            letter-spacing: -0.05em;
        }

        .aq-gauge-inner small {
            display: block;
            margin-top: 6px;
            color: var(--aq-muted);
            font-size: 0.84rem;
        }

        .aq-focus-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            margin-top: 18px;
        }

        .aq-stat-row {
            padding: 12px 14px;
            border-radius: 14px;
            background: #F9FAFB;
            border: 1px solid #E5E7EB;
        }

        .aq-stat-row span {
            display: block;
            color: var(--aq-muted);
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
        }

        .aq-stat-row strong {
            display: block;
            margin-top: 6px;
            color: var(--aq-ink);
            font-size: 1.05rem;
            letter-spacing: -0.02em;
        }

        .aq-focus-actions {
            display: flex;
            gap: 10px;
            margin-top: 18px;
        }

        .aq-btn-inline {
            padding: 10px 16px;
            border: 1px solid var(--aq-border);
            background: #FFFFFF;
            color: var(--aq-ink);
        }

        .aq-btn-inline-primary {
            background: #0AB600;
            border-color: #0AB600;
            color: #fff;
        }

        .aq-btn-inline-primary:hover {
            background: #089A00;
            border-color: #089A00;
            color: #fff;
        }

        .aq-device-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .aq-device-card {
            padding: 18px;
            border-radius: 20px;
            animation: aq-rise 0.82s ease both;
        }

        .aq-device-top,
        .aq-device-meta,
        .aq-device-actions,
        .aq-activity-item-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
        }

        .aq-device-name {
            margin: 0;
            color: var(--aq-ink);
            font-size: 1.02rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        .aq-device-subtext,
        .aq-device-code,
        .aq-activity-meta,
        .aq-empty-note {
            color: var(--aq-muted);
            line-height: 1.5;
            font-size: 0.86rem;
        }

        .aq-device-meta {
            margin-top: 14px;
            align-items: center;
        }

        .aq-device-metrics {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 16px;
        }

        .aq-device-metric {
            padding: 10px 12px;
            border-radius: 12px;
            background: #F9FAFB;
            border: 1px solid #E5E7EB;
        }

        .aq-device-metric span {
            display: block;
            color: var(--aq-muted);
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
        }

        .aq-device-metric strong {
            display: block;
            margin-top: 4px;
            color: var(--aq-ink);
            font-size: 0.96rem;
        }

        .aq-device-actions {
            margin-top: 18px;
            flex-wrap: wrap;
        }

        .aq-device-action,
        .aq-device-delete {
            border: 1px solid transparent;
            border-radius: 999px;
            padding: 8px 14px;
            font-size: 0.84rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .aq-device-action {
            background: #E8F8E8;
            color: #088E00;
            border-color: #BBEABE;
        }

        .aq-device-action-secondary {
            background: #F0FDF4;
            color: #065F00;
            border-color: #DCFCE7;
        }

        .aq-device-delete {
            background: #FEE2E2;
            color: #B91C1C;
            border-color: #FECACA;
        }

        .aq-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.02em;
        }

        .aq-pill-good {
            background: #E8F8E8;
            color: #088E00;
            border: 1px solid #BBEABE;
        }

        .aq-pill-watch {
            background: #FEF3C7;
            color: #B45309;
            border: 1px solid #FDE68A;
        }

        .aq-pill-risk {
            background: #FEE2E2;
            color: #B91C1C;
            border: 1px solid #FECACA;
        }

        .aq-pill-muted {
            background: #F3F4F6;
            color: #6B7280;
            border: 1px solid #E5E7EB;
        }

        .aq-activity-grid {
            margin-top: 6px;
        }

        .aq-activity-item {
            padding: 16px 0;
            border-top: 1px solid #F3F4F6;
        }

        .aq-activity-item:first-child {
            padding-top: 0;
            border-top: 0;
        }

        .aq-activity-values {
            margin-top: 14px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(112px, 1fr));
            gap: 10px;
        }

        .aq-activity-value {
            padding: 10px 12px;
            border-radius: 12px;
            background: #F9FAFB;
            border: 1px solid #E5E7EB;
        }

        .aq-activity-value span {
            display: block;
            color: var(--aq-muted);
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
        }

        .aq-activity-value strong {
            display: block;
            margin-top: 4px;
            color: var(--aq-ink);
            font-size: 0.96rem;
            line-height: 1.4;
        }

        .aq-pagination {
            margin-top: 18px;
        }

        .aq-empty-state {
            padding: 26px;
            border-radius: 20px;
            background: #F9FAFB;
            border: 1px dashed #D1D5DB;
            text-align: center;
            color: var(--aq-muted);
            line-height: 1.7;
        }

        .aq-modal {
            position: fixed;
            inset: 0;
            z-index: 60;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(15, 26, 18, 0.6);
            backdrop-filter: blur(6px);
            overflow-y: auto;
        }

        .aq-modal.flex {
            display: flex;
        }

        .aq-modal-card {
            width: min(100%, 560px);
            max-height: calc(100vh - 32px);
            max-height: calc(100dvh - 32px);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            margin: auto;
            padding: 24px;
            border-radius: 24px;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .aq-modal-card form {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
            overflow: hidden;
        }

        .aq-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
            flex-shrink: 0;
        }

        .aq-modal-head h3 {
            margin: 0;
            color: var(--aq-ink);
            font-size: 1.3rem;
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .aq-modal-close {
            border: 1px solid #E5E7EB;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
            background: #F9FAFB;
            color: var(--aq-ink);
            font-size: 1.1rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }

        .aq-modal-grid {
            display: grid;
            gap: 14px;
            overflow-y: auto;
            padding-right: 4px;
            flex: 1;
            min-height: 0;
        }

        .aq-modal-field label {
            display: block;
            margin-bottom: 6px;
            color: var(--aq-ink);
            font-size: 0.84rem;
            font-weight: 700;
        }

        .aq-modal-field input,
        .aq-modal-field textarea {
            width: 100%;
            border-radius: 12px;
            border: 1px solid #D1D5DB;
            padding: 11px 14px;
            background: #fff;
            color: var(--aq-ink);
            outline: none;
            transition: all 0.2s ease;
        }

        .aq-modal-field input:focus,
        .aq-modal-field textarea:focus {
            border-color: #0AB600;
            outline: 2px solid rgba(10, 182, 0, 0.2);
        }

        .aq-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #F3F4F6;
            flex-shrink: 0;
        }

        .aq-modal-cancel,
        .aq-modal-submit {
            border: 1px solid transparent;
            border-radius: 999px;
            padding: 10px 18px;
            font-size: 0.88rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .aq-modal-cancel {
            background: #F3F4F6;
            border-color: #E5E7EB;
            color: var(--aq-ink);
        }

        .aq-modal-submit {
            background: #0AB600;
            color: #fff;
        }

        .aq-modal-submit:hover {
            background: #089A00;
        }

        @keyframes aq-rise {
            from {
                opacity: 0;
                transform: translateY(14px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes aq-rise-soft {
            from {
                opacity: 0;
                transform: translateY(10px) scale(0.985);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes aq-stage-float {
            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-8px);
            }
        }

        @keyframes aq-water-drift {
            0%,
            100% {
                transform: translate3d(0, 0, 0) rotate(0deg);
            }

            50% {
                transform: translate3d(-7%, 14%, 0) rotate(-3deg);
            }
        }

        @keyframes aq-card-glint {
            0%,
            100% {
                transform: translateX(-150%) rotate(12deg);
                opacity: 0;
            }

            18%,
            62% {
                opacity: 0;
            }

            34% {
                transform: translateX(175%) rotate(12deg);
                opacity: 0.85;
            }
        }

        @keyframes aq-gauge-float {
            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-8px);
            }
        }

        @keyframes aq-gauge-pulse {
            0%,
            100% {
                transform: scale(1);
                opacity: 0.45;
            }

            50% {
                transform: scale(1.07);
                opacity: 1;
            }
        }

        @media (max-width: 1200px) {
            .aq-main-grid,
            .aq-bottom-grid,
            .aq-overview-grid,
            .aq-hero {
                grid-template-columns: 1fr;
            }

            .aq-focus-card {
                max-width: 780px;
            }
        }

        @media (max-width: 960px) {
            .aq-metrics,
            .aq-device-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .aq-chip-row {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .aq-hero {
                padding: 26px;
            }
        }

        @media (max-width: 640px) {
            .aq-page {
                padding: 18px 12px 32px;
            }

            .aq-hero,
            .aq-panel,
            .aq-metric-card,
            .aq-device-card {
                border-radius: 24px;
            }

            .aq-hero h1 {
                max-width: none;
                font-size: 2.35rem;
            }

            .aq-metrics,
            .aq-device-grid,
            .aq-chip-row,
            .aq-readout-grid,
            .aq-focus-stats {
                grid-template-columns: 1fr;
            }

            .aq-hero-mini-grid {
                grid-template-columns: 1fr;
            }

            .aq-device-actions,
            .aq-focus-actions,
            .aq-modal-actions {
                flex-direction: column;
            }

            .aq-gauge {
                width: 196px;
                height: 196px;
            }
        }

        /* ── Early Warning & Audio Siren Alarm System ── */
        .aq-alert-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 12px 20px;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 18px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
            transition: all 0.3s ease;
        }

        .aq-alert-status-left {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 0.88rem;
            font-weight: 600;
            color: #1F2937;
        }

        .aq-radar-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #10B981;
            position: relative;
            flex-shrink: 0;
        }

        .aq-radar-dot::after {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            border: 2px solid rgba(16, 185, 129, 0.5);
            animation: aq-radar-pulse 2s cubic-bezier(0.24, 0, 0.38, 1) infinite;
        }

        @keyframes aq-radar-pulse {
            0% { transform: scale(0.6); opacity: 1; }
            100% { transform: scale(2.2); opacity: 0; }
        }

        .aq-alert-controls {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .aq-control-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 1px solid #E5E7EB;
            background: #F9FAFB;
            color: #374151;
        }

        .aq-control-btn:hover {
            background: #F3F4F6;
            color: #111827;
        }

        .aq-control-btn.active {
            background: #ECFDF5;
            color: #065F00;
            border-color: #A7F3D0;
        }

        .aq-control-btn.playing {
            background: #FEF2F2;
            color: #DC2626;
            border-color: #FECDD3;
        }

        /* Urgent Emergency Alarm Banner */
        .aq-emergency-banner {
            display: none;
            background: linear-gradient(135deg, #7F1D1D 0%, #991B1B 50%, #B91C1C 100%);
            border: 2px solid #EF4444;
            border-radius: 20px;
            padding: 18px 24px;
            margin-bottom: 20px;
            color: #FFFFFF;
            box-shadow: 0 10px 30px rgba(239, 68, 68, 0.35);
            animation: aq-emergency-glow 1.5s infinite alternate;
        }

        .aq-emergency-banner.show {
            display: block;
        }

        @keyframes aq-emergency-glow {
            0% { box-shadow: 0 0 15px rgba(239, 68, 68, 0.4); }
            100% { box-shadow: 0 0 35px rgba(239, 68, 68, 0.85); }
        }

        .aq-emergency-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }

        .aq-emergency-info {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .aq-emergency-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #FEE2E2;
            flex-shrink: 0;
            animation: aq-danger-shake 0.8s infinite;
        }

        @keyframes aq-danger-shake {
            0%, 100% { transform: rotate(0deg); }
            20% { transform: rotate(-10deg); }
            40% { transform: rotate(10deg); }
            60% { transform: rotate(-6deg); }
            80% { transform: rotate(6deg); }
        }

        .aq-emergency-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .aq-btn-silence {
            background: #FFFFFF;
            color: #991B1B;
            font-weight: 700;
            padding: 9px 18px;
            border-radius: 999px;
            font-size: 0.86rem;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .aq-btn-silence:hover {
            background: #FEE2E2;
        }

        /* ── WQI & Lake Toxicity Index Card ── */
        .aq-wqi-panel {
            background: #FFFFFF;
            border-radius: 24px;
            padding: 24px;
            border: 1px solid #E5E7EB;
            margin-top: 28px;
            margin-bottom: 32px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
            animation: aq-rise 0.7s ease both;
        }

        .aq-wqi-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(0, 1.8fr);
            gap: 24px;
            align-items: stretch;
        }

        @media (max-width: 990px) {
            .aq-wqi-grid {
                grid-template-columns: 1fr;
            }
        }

        .aq-wqi-hero-card {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            border-radius: 20px;
            padding: 22px;
            color: #FFFFFF;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .aq-wqi-hero-card::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -20%;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(16, 185, 129, 0.25) 0%, transparent 70%);
            pointer-events: none;
        }

        .aq-subscore-item {
            margin-bottom: 12px;
        }

        .aq-subscore-bar-bg {
            width: 100%;
            height: 7px;
            border-radius: 999px;
            background: #E2E8F0;
            overflow: hidden;
            margin-top: 5px;
        }

        .aq-subscore-bar-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.8s ease;
        }
    </style>

    <div class="aq-page">
        <div class="aq-shell">
            @if (session('status') || session('success'))
                <div class="aq-flash">
                    <i class="fa-solid fa-circle-check mr-2 text-[#0AB600]"></i>
                    {{ session('status') ?? session('success') }}
                </div>
            @endif

            <!-- 🚨 Emergency Critical Alert Banner (Dynamic) -->
            <div id="aquaEmergencyBanner" class="aq-emergency-banner" role="alert">
                <div class="aq-emergency-flex">
                    <div class="aq-emergency-info">
                        <div class="aq-emergency-icon">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="bg-white/20 text-white text-[11px] font-extrabold uppercase px-2 py-0.5 rounded-full tracking-wider border border-white/30">
                                    {{ __('ui.risk_critical') }}
                                </span>
                                <strong id="emergencyTitle" class="text-lg font-extrabold text-white tracking-tight">
                                    {{ __('ui.critical_alert_detected') }}
                                </strong>
                            </div>
                            <p id="emergencyDesc" class="text-sm text-red-100 font-medium m-0">
                                {{ __('ui.critical_alert_desc') }}
                            </p>
                        </div>
                    </div>
                    <div class="aq-emergency-actions">
                        <button type="button" onclick="window.AquaAlert?.stopAlarm()" class="aq-btn-silence">
                            <i class="fa-solid fa-volume-xmark mr-1.5 text-red-600"></i> {{ __('ui.silence_alarm') }}
                        </button>
                        <a id="emergencyDeviceLink" href="{{ route('devices.index') }}" class="aq-btn aq-btn-secondary text-xs py-2 px-4 border-white/40">
                            <i class="fa-solid fa-arrow-right mr-1"></i> {{ __('ui.view_device_telemetry') }}
                        </a>
                    </div>
                </div>
            </div>

            <!-- 🎛️ IoT Early Warning & Audio Siren Control Bar -->
            <div class="aq-alert-bar">
                <div class="aq-alert-status-left">
                    <div class="aq-radar-dot"></div>
                    <span>{{ __('ui.early_warning_system') }} · <span class="text-emerald-700 font-bold">{{ __('ui.alarm_system_live') }}</span></span>
                </div>

                <div class="aq-alert-controls">
                    <!-- Notification Permission Button -->
                    <button type="button" id="btnPushPermission" onclick="window.AquaAlert?.requestNotificationPermission()" class="aq-control-btn">
                        <i class="fa-solid fa-bell"></i>
                        <span id="txtPushPermission">{{ __('ui.enable_push') }}</span>
                    </button>

                    <!-- Sound Alarm Toggle -->
                    <button type="button" id="btnSoundToggle" onclick="toggleAquaSound()" class="aq-control-btn active">
                        <i id="iconSoundToggle" class="fa-solid fa-volume-high text-emerald-600"></i>
                        <span id="txtSoundToggle">{{ __('ui.sound_active') }}</span>
                    </button>

                    <!-- Siren Sound Test -->
                    <button type="button" onclick="window.AquaAlert?.testAlarm()" class="aq-control-btn text-blue-700 bg-blue-50 border-blue-200 hover:bg-blue-100" title="{{ __('ui.test_alarm') }}">
                        <i class="fa-solid fa-play text-blue-600"></i>
                        <span>{{ __('ui.test_alarm') }}</span>
                    </button>
                </div>
            </div>

            <section class="aq-hero">
                <div class="aq-hero-video" aria-hidden="true">
                    <video autoplay muted loop playsinline preload="auto">
                        <source src="{{ asset('assets/images/_MConverter.eu_vid_mp_.webm') }}" type="video/webm">
                    </video>
                </div>

                <div class="aq-hero-copy">
                    <span class="aq-eyebrow">AquaSmart IoT Telemetry</span>
                    <h1>{{ __('ui.hero_title') }}</h1>
                    <p>
                        {{ __('ui.hero_subtitle') }}
                    </p>

                    <div class="aq-hero-actions">
                        <button type="button" onclick="openCreateDeviceModal()" class="aq-btn aq-btn-primary">
                            <i class="fa-solid fa-plus mr-1"></i> {{ __('ui.add_device') }}
                        </button>
                        <a href="{{ route('devices.index') }}" class="aq-btn aq-btn-secondary">{{ __('ui.manage_devices') }}</a>
                        <a href="{{ route('user.reports') }}" class="aq-btn aq-btn-secondary" style="background: rgba(255,255,255,0.18);">
                            <i class="fa-solid fa-file-export mr-1 text-emerald-300"></i> {{ __('ui.reports_and_export') }}
                        </a>
                    </div>
                </div>

                <div class="aq-hero-aside">
                    <div class="aq-status-banner">
                        <span class="aq-status-label">{{ __('ui.farm_status_label') }}</span>
                        <strong>{{ $farmStatus }}</strong>
                        <p>{{ $farmMessage }}</p>
                    </div>

                    <div class="aq-hero-mini-grid">
                        <div class="aq-mini-stat">
                            <span>{{ __('ui.latest_sync') }}</span>
                            <strong>{{ $lastSync }}</strong>
                            <p>{{ __('ui.latest_sync_desc') }}</p>
                        </div>
                        <div class="aq-mini-stat">
                            <span>{{ __('ui.active_device') }}</span>
                            <strong>{{ $liveDevicesCount }}/{{ $deviceCount }}</strong>
                            <p>{{ __('ui.devices_stable_now', ['count' => $stableDevicesCount]) }}</p>
                        </div>
                        <div class="aq-mini-stat">
                            <span>{{ __('ui.avg_risk') }}</span>
                            <strong>{{ $avgRiskRaw !== null ? $formatMetric($avgRiskRaw, 0, '%') : '--' }}</strong>
                            <p>{{ __('ui.avg_risk_desc') }}</p>
                        </div>
                        <div class="aq-mini-stat">
                            <span>{{ __('ui.issues_detected') }}</span>
                            <strong>{{ $issueCount }}</strong>
                            <p>{{ __('ui.issues_detected_desc') }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="aq-metrics">
                <article class="aq-metric-card" style="animation-delay: 0.05s;">
                    <div class="aq-metric-label">
                        <span>{{ __('ui.connected_devices') }}</span>
                        <span>{{ $deviceCount > 0 ? '01' : '00' }}</span>
                    </div>
                    <div class="aq-metric-value">{{ $deviceCount }}</div>
                    <div class="aq-metric-foot">{{ __('ui.connected_devices_desc') }}</div>
                </article>

                <article class="aq-metric-card" style="animation-delay: 0.1s;">
                    <div class="aq-metric-label">
                        <span>{{ __('ui.avg_ph') }}</span>
                        <span>02</span>
                    </div>
                    <div class="aq-metric-value">{{ $avgPhRaw !== null ? $formatMetric($avgPhRaw, 1) : '--' }}</div>
                    <div class="aq-metric-foot">{{ __('ui.avg_ph_desc') }}</div>
                </article>

                <article class="aq-metric-card" style="animation-delay: 0.15s;">
                    <div class="aq-metric-label">
                        <span>{{ __('ui.avg_do') }}</span>
                        <span>03</span>
                    </div>
                    <div class="aq-metric-value">{{ $avgDoRaw !== null ? $formatMetric($avgDoRaw, 1, ' mg/L') : '--' }}</div>
                    <div class="aq-metric-foot">{{ __('ui.avg_do_desc') }}</div>
                </article>

                <article class="aq-metric-card" style="animation-delay: 0.2s;">
                    <div class="aq-metric-label">
                        <span>{{ __('ui.avg_temp') }}</span>
                        <span>04</span>
                    </div>
                    <div class="aq-metric-value">{{ $avgTempRaw !== null ? $formatMetric($avgTempRaw, 1, ' C') : '--' }}</div>
                    <div class="aq-metric-foot">{{ __('ui.avg_temp_desc') }}</div>
                </article>
            </section>

            <!-- 🌊 Comprehensive Water Quality Index (WQI) & Lake Toxicity Panel -->
            @php
                $primaryWqi = $primaryCard ? ($primaryCard['wqi'] ?? \App\Services\WaterQualityCalculator::evaluate($primaryCard['reading'])) : \App\Services\WaterQualityCalculator::evaluate(null);
            @endphp
            <section class="aq-wqi-panel">
                <div class="flex items-center justify-between flex-wrap gap-3 mb-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700">
                                <i class="fa-solid fa-droplet text-sm"></i>
                            </span>
                            <h2 class="text-xl font-extrabold text-gray-900 tracking-tight m-0">{{ __('ui.wqi_title') }} & {{ __('ui.toxicity_index') }}</h2>
                        </div>
                        <p class="text-xs text-gray-500 m-0">{{ __('ui.wqi_score_desc') }}</p>
                    </div>

                    @if ($primaryWqi['has_data'])
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold tracking-wide {{ $primaryWqi['badge_class'] }}">
                            <span class="w-2 h-2 rounded-full {{ $primaryWqi['tone'] === 'good' ? 'bg-emerald-500' : ($primaryWqi['tone'] === 'watch' ? 'bg-amber-500' : 'bg-rose-500') }}"></span>
                            {{ $primaryWqi['category_label'] }}
                        </span>
                    @endif
                </div>

                <div class="aq-wqi-grid">
                    <!-- Left: Hero Aggregate Gauge Cards -->
                    <div class="aq-wqi-hero-card">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs uppercase font-bold text-slate-400 tracking-wider">
                                {{ $primaryCard ? $primaryCard['device']->name : 'Stasiun Pemantau' }}
                            </span>
                            <span class="text-[11px] text-slate-300 bg-white/10 px-2 py-0.5 rounded font-medium">
                                {{ $primaryWqi['has_data'] ? 'Weighted Arithmetic Index' : 'Standby' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3.5 my-2">
                            <div class="bg-white/10 rounded-2xl p-3.5 border border-white/10 text-center">
                                <span class="text-[11px] uppercase font-bold text-emerald-300 block mb-1">Skor WQI Air</span>
                                <strong class="text-3xl font-extrabold text-white tracking-tight">
                                    {{ $primaryWqi['has_data'] ? $primaryWqi['wqi'] : '--' }}
                                </strong>
                                <span class="text-[10px] text-slate-300 block mt-0.5">/ 100 (Optimal)</span>
                            </div>

                            <div class="bg-white/10 rounded-2xl p-3.5 border border-white/10 text-center">
                                <span class="text-[11px] uppercase font-bold text-rose-300 block mb-1">Skor Toksisitas</span>
                                <strong class="text-3xl font-extrabold {{ $primaryWqi['toxicity_score'] > 50 ? 'text-rose-400' : ($primaryWqi['toxicity_score'] > 20 ? 'text-amber-300' : 'text-emerald-300') }} tracking-tight">
                                    {{ $primaryWqi['has_data'] ? $primaryWqi['toxicity_score'] : '--' }}
                                </strong>
                                <span class="text-[10px] text-slate-300 block mt-0.5">/ 100 (Batas Bahaya: >50)</span>
                            </div>
                        </div>

                        <div class="mt-3 pt-3 border-t border-white/10 flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-info text-emerald-400 text-sm mt-0.5 flex-shrink-0"></i>
                            <p class="text-xs text-slate-200 leading-relaxed m-0">
                                {{ $primaryWqi['action_hint'] }}
                            </p>
                        </div>
                    </div>

                    <!-- Right: Sub-Index Breakdown per Sensor -->
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-xs font-bold uppercase text-slate-600 tracking-wider m-0">
                                {{ __('ui.parameter_breakdown') }}
                            </h4>
                            <span class="text-[11px] text-slate-500 font-medium">Kualitas Sub-Index</span>
                        </div>

                        @if ($primaryWqi['has_data'] && count($primaryWqi['sub_indices']) > 0)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-2.5">
                                @foreach ($primaryWqi['sub_indices'] as $key => $sub)
                                    <div class="aq-subscore-item">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-semibold text-slate-700">{{ $sub['name'] }}: <strong class="text-slate-900">{{ $sub['val'] }} {{ $sub['unit'] }}</strong></span>
                                            <span class="font-bold {{ $sub['status'] === 'good' ? 'text-emerald-600' : ($sub['status'] === 'watch' ? 'text-amber-600' : 'text-rose-600') }}">
                                                {{ $sub['score'] }}%
                                            </span>
                                        </div>
                                        <div class="aq-subscore-bar-bg">
                                            <div class="aq-subscore-bar-fill {{ $sub['status'] === 'good' ? 'bg-emerald-500' : ($sub['status'] === 'watch' ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $sub['score'] }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="py-6 text-center text-slate-400 text-xs">
                                <i class="fa-solid fa-chart-simple text-2xl mb-1.5 text-slate-300 block"></i>
                                {{ __('ui.no_data_yet') }}
                            </div>
                        @endif
                    </div>
                </div>

                <!-- ⚡ Actionable Insights & Instant Mitigations -->
                @if ($primaryWqi['has_data'] && !empty($primaryWqi['insights']))
                    <div class="mt-5 pt-5 border-t border-slate-200">
                        <div class="flex items-center justify-between flex-wrap gap-2 mb-3.5">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-amber-100 text-amber-800">
                                    <i class="fa-solid fa-bolt-lightning text-xs"></i>
                                </span>
                                <h3 class="text-sm font-bold text-slate-800 tracking-tight m-0">
                                    {{ __('ui.actionable_insights') }}
                                </h3>
                            </div>
                            <span class="text-[11px] text-slate-500 font-semibold bg-slate-100 px-2.5 py-0.5 rounded-full">
                                {{ count($primaryWqi['insights']) }} Rekomendasi Lapangan
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            @foreach ($primaryWqi['insights'] as $insight)
                                <div class="flex items-start gap-3 p-3.5 rounded-xl border transition-all duration-200 {{ $insight['severity'] === 'danger' ? 'bg-rose-50/80 border-rose-200' : ($insight['severity'] === 'warning' ? 'bg-amber-50/80 border-amber-200' : 'bg-emerald-50/80 border-emerald-200') }}">
                                    <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0 {{ $insight['icon_bg'] }}">
                                        <i class="{{ $insight['icon'] }} text-base"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 mb-1 flex-wrap">
                                            <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-full border {{ $insight['badge_class'] }}">
                                                {{ $insight['urgency'] }}
                                            </span>
                                            <span class="text-xs font-bold text-slate-900 truncate">
                                                {{ $insight['title'] }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-700 leading-relaxed m-0 font-medium">
                                            {{ $insight['action'] }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            <section class="aq-main-grid">
                <div class="aq-panel">
                    <div class="aq-panel-header">
                        <div>
                            <h2>{{ __('ui.main_pond_summary') }}</h2>
                            <p>{{ __('ui.main_pond_summary_desc') }}</p>
                        </div>
                        <span class="aq-pill {{ $toneClass($farmTone) }}">{{ $farmStatus }}</span>
                    </div>

                    <div class="aq-overview-grid">
                        <div class="aq-pond-stage">
                            @if ($primaryCard)
                                <div class="aq-stage-top">
                                    <div>
                                        <span class="aq-pill {{ $toneClass($primaryCard['status']['tone']) }}">
                                            {{ $primaryCard['status']['label'] }}
                                        </span>
                                        <h3 class="aq-stage-title">{{ $primaryCard['device']->name }}</h3>
                                        <p class="aq-stage-subtitle">
                                            {{ $primaryCard['device']->location ?: __('ui.location_empty') }}.
                                            {{ __('ui.device_code_sync_line', ['code' => $primaryCard['device']->device_code, 'time' => optional($primaryCard['timestamp'])->diffForHumans()]) }}
                                        </p>
                                    </div>
                                    <div class="aq-chip">
                                        <span>{{ __('ui.health_score') }}</span>
                                        <strong>{{ $primaryCard['status']['score'] }}/100</strong>
                                    </div>
                                </div>

                                <div class="aq-chip-row">
                            <div class="aq-chip">
                                <span>{{ __('ui.water_temp') }}</span>
                                <strong>{{ $formatMetric($primaryCard['reading']->water_temperature, 1, ' C') }}</strong>
                            </div>
                                    <div class="aq-chip">
                                        <span>pH</span>
                                        <strong>{{ $formatMetric($primaryCard['reading']->ph, 1) }}</strong>
                                    </div>
                                    <div class="aq-chip">
                                        <span>DO</span>
                                        <strong>{{ $formatMetric($primaryCard['reading']->dissolved_oxygen, 1, ' mg/L') }}</strong>
                                    </div>
                                </div>

                                <div class="aq-readout-grid">
                                    <div class="aq-readout">
                                        <span>Turbidity</span>
                                        <strong>{{ $formatMetric($primaryCard['reading']->turbidity_ntu, 1, ' NTU') }}</strong>
                                    </div>
                                    <div class="aq-readout">
                                        <span>EC</span>
                                        <strong>{{ $formatMetric($primaryCard['reading']->ec_s_m, 4, ' us/m') }}</strong>
                                    </div>
                                    <div class="aq-readout">
                                        <span>TDS</span>
                                        <strong>{{ $formatMetric($primaryCard['reading']->tds_ppm, 0, ' ppm') }}</strong>
                                    </div>
                                    <div class="aq-readout">
                                        <span>ORP</span>
                                        <strong>{{ $formatMetric($primaryCard['reading']->orp_mv, 0, ' mV') }}</strong>
                                    </div>
                                </div>
                            @else
                                <div class="aq-focus-empty">
                                    <div>
                                        <span class="aq-pill aq-pill-muted">{{ __('ui.no_data_yet') }}</span>
                                        <p class="aq-empty-note">
                                            {{ __('ui.add_device_hint') }}
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="aq-chart-card">
                            <div class="aq-panel-header flex-wrap">
                                <div>
                                    <h3>{{ __('ui.water_quality_trend') }}</h3>
                                    <p>{{ __('ui.water_quality_trend_desc') }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @foreach (['1h' => '1 Jam', '24h' => '1 Hari', '7d' => '1 Minggu'] as $key => $label)
                                        <a href="{{ route('user.dashboard', array_merge(request()->except('page'), ['period' => $key])) }}"
                                           class="px-3 py-1 rounded-full text-xs font-semibold border transition {{ $activePeriod === $key ? 'bg-[#0AB600] text-white border-[#0AB600]' : 'bg-white text-[#4B5563] border-[#E5E7EB] hover:bg-gray-50' }}">
                                            {{ $label }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>

                            <div class="aq-chart-meta">
                                <span class="aq-temp">{{ __('ui.water_temp') }}</span>
                                <span class="aq-ph">pH</span>
                                <span class="aq-do">DO</span>
                            </div>

                            @if ($trendLabels->isNotEmpty())
                                <div class="aq-chart-box">
                                    <canvas id="qualityTrendChart"></canvas>
                                </div>
                            @else
                                <div class="aq-focus-empty" style="min-height: 260px;">
                                    <div>
                                        <span class="aq-pill aq-pill-muted">{{ __('ui.no_trend') }}</span>
                                        <p class="aq-empty-note">
                                            {{ __('ui.no_trend_desc') }}
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <aside class="aq-panel aq-focus-card">
                    <div class="aq-panel-header">
                        <div>
                            <h3>{{ __('ui.focus_monitoring') }}</h3>
                            <p>{{ __('ui.focus_monitoring_desc') }}</p>
                        </div>
                    </div>

                    @if ($primaryCard)
                        <div class="aq-focus-head">
                            <div>
                                <span class="aq-pill {{ $toneClass($primaryCard['status']['tone']) }}">
                                    {{ $primaryCard['status']['label'] }}
                                </span>
                                <p class="aq-focus-device">
                                    {{ $primaryCard['device']->name }}<br>
                                    {{ $primaryCard['device']->location ?: __('ui.location_empty') }}
                                </p>
                            </div>
                            <div class="aq-chip">
                                <span>{{ __('ui.risk') }}</span>
                                <strong>{{ $formatMetric($primaryCard['reading']->risk_level !== null ? $primaryCard['reading']->risk_level * 100 : null, 0, '%') }}</strong>
                            </div>
                        </div>

                        <div class="aq-gauge" style="--aq-score: {{ max(0, min(360, (int) round($primaryCard['status']['score'] * 3.6))) }};">
                            <div class="aq-gauge-inner">
                                <span>{{ __('ui.water_temp') }}</span>
                                <strong>{{ $formatMetric($primaryCard['reading']->water_temperature, 1) }}</strong>
                                <small>&deg;C</small>
                            </div>
                        </div>

                        <div class="aq-focus-stats">
                            <div class="aq-stat-row">
                                <span>pH</span>
                                <strong>{{ $formatMetric($primaryCard['reading']->ph, 1) }}</strong>
                            </div>
                            <div class="aq-stat-row">
                                <span>DO</span>
                                <strong>{{ $formatMetric($primaryCard['reading']->dissolved_oxygen, 1, ' mg/L') }}</strong>
                            </div>
                            <div class="aq-stat-row">
                                <span>TDS</span>
                                <strong>{{ $formatMetric($primaryCard['reading']->tds_ppm, 0, ' ppm') }}</strong>
                            </div>
                            <div class="aq-stat-row">
                                <span>ORP</span>
                                <strong>{{ $formatMetric($primaryCard['reading']->orp_mv, 0, ' mV') }}</strong>
                            </div>
                        </div>

                        <div class="aq-focus-actions">
                            <a href="{{ route('devices.show', $primaryCard['device']->id) }}" class="aq-btn-inline aq-btn-inline-primary">
                                {{ __('ui.view_detail') }}
                            </a>
                            <button
                                type="button"
                                class="aq-btn-inline"
                                onclick='openEditModal(@json($primaryEditPayload))'
                            >
                                {{ __('ui.edit_device') }}
                            </button>
                        </div>
                    @else
                        <div class="aq-focus-empty">
                            <div>
                                <span class="aq-pill aq-pill-muted">{{ __('ui.no_active_device') }}</span>
                                <p class="aq-empty-note">
                                    {{ __('ui.no_active_device_desc') }}
                                </p>
                            </div>
                        </div>
                    @endif
                </aside>
            </section>

            <section class="aq-bottom-grid">
                <div class="aq-panel">
                    <div class="aq-panel-header">
                        <div>
                            <h3>{{ __('ui.devices_ponds_heading') }}</h3>
                            <p>{{ __('ui.devices_ponds_heading_desc') }}</p>
                        </div>
                        <button type="button" onclick="openCreateDeviceModal()" class="aq-btn-inline aq-btn-inline-primary">
                            <i class="fa-solid fa-plus mr-1"></i> {{ __('ui.add_device') }}
                        </button>
                    </div>

                    @if ($deviceCards->isEmpty())
                        <div class="aq-empty-state">
                            <p>{{ __('ui.no_devices_registered') }}</p>
                            <div class="mt-4">
                                <button type="button" onclick="openCreateDeviceModal()" class="aq-btn-inline aq-btn-inline-primary">
                                    <i class="fa-solid fa-plus mr-1"></i> {{ __('ui.add_device') }}
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="aq-device-grid">
                            @foreach ($deviceCards as $card)
                                @php
                                    $deviceEditPayload = [
                                        'id' => $card['device']->id,
                                        'name' => $card['device']->name,
                                        'device_code' => $card['device']->device_code,
                                        'location' => $card['device']->location,
                                        'description' => $card['device']->description,
                                    ];
                                @endphp
                                <article class="aq-device-card" id="dashboard-device-card-{{ $card['device']->id }}" style="animation-delay: {{ 0.03 * ($loop->index + 1) }}s;">
                                    <div class="aq-device-top">
                                        <div>
                                            <h4 class="aq-device-name">{{ $card['device']->name }}</h4>
                                            <div class="aq-device-subtext">
                                                {{ $card['device']->location ?: __('ui.location_empty') }}
                                            </div>
                                        </div>
                                        <span id="dashboard-device-pill-{{ $card['device']->id }}" class="aq-pill {{ $toneClass($card['status']['tone']) }}">
                                            {{ $card['status']['label'] }}
                                        </span>
                                    </div>

                                    <div class="aq-device-meta">
                                        <div class="aq-device-code">Code: {{ $card['device']->device_code }}</div>
                                        <div class="aq-device-subtext" id="dashboard-device-time-{{ $card['device']->id }}">
                                            {{ $card['timestamp'] ? $card['timestamp']->diffForHumans() : __('ui.no_sync') }}
                                        </div>
                                    </div>

                                    <div class="aq-device-subtext" style="margin-top: 10px;">
                                        {{ $card['device']->description ? \Illuminate\Support\Str::limit($card['device']->description, 90) : __('ui.no_device_description') }}
                                    </div>

                                    <div id="dashboard-device-metrics-{{ $card['device']->id }}">
                                    @if ($card['reading'])
                                        <div class="aq-device-metrics">
                                            <div class="aq-device-metric">
                                                <span>{{ __('ui.temp_short') }}</span>
                                                <strong>{{ $formatMetric($card['reading']->water_temperature, 1, ' C') }}</strong>
                                            </div>
                                            <div class="aq-device-metric">
                                                <span>pH</span>
                                                <strong>{{ $formatMetric($card['reading']->ph, 1) }}</strong>
                                            </div>
                                            <div class="aq-device-metric">
                                                <span>DO</span>
                                                <strong>{{ $formatMetric($card['reading']->dissolved_oxygen, 1, ' mg/L') }}</strong>
                                            </div>
                                            <div class="aq-device-metric">
                                                <span>{{ __('ui.risk') }}</span>
                                                <strong>{{ $formatMetric($card['reading']->risk_level !== null ? $card['reading']->risk_level * 100 : null, 0, '%') }}</strong>
                                            </div>
                                        </div>
                                    @else
                                        <div class="aq-empty-state" style="margin-top: 16px; padding: 18px;">
                                            {{ __('ui.device_no_data') }}
                                        </div>
                                    @endif
                                    </div>

                                    <div class="aq-device-actions">
                                        <a href="{{ route('devices.show', $card['device']->id) }}" class="aq-device-action">
                                            {{ __('ui.detail') }}
                                        </a>
                                        <button
                                            type="button"
                                            class="aq-device-action aq-device-action-secondary"
                                            onclick='openEditModal(@json($deviceEditPayload))'
                                        >
                                            {{ __('ui.edit') }}
                                        </button>
                                        <form action="{{ route('devices.destroy', $card['device']->id) }}" method="POST" onsubmit="return confirm('{{ __('ui.confirm_delete') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="redirect_to" value="dashboard">
                                            <button type="submit" class="aq-device-delete">{{ __('ui.delete') }}</button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="aq-panel">
                    <div class="aq-panel-header">
                        <div>
                            <h3>{{ __('ui.latest_activity') }}</h3>
                            <p>{{ __('ui.latest_activity_desc') }}</p>
                        </div>
                    </div>

                    @if (! $latestOverall)
                        <div class="aq-empty-state">
                            {{ __('ui.no_readings_recorded') }}
                        </div>
                    @else
                        <div class="aq-activity-grid">
                            <article class="aq-activity-item">
                                <div class="aq-activity-item-top">
                                    <div>
                                        <h4 class="aq-device-name">{{ $latestOverall->device->name }}</h4>
                                        <div class="aq-activity-meta">
                                            {{ $latestOverallTime ? $latestOverallTime->format('d M Y H:i') : '-' }}
                                        </div>
                                    </div>
                                    <span class="aq-pill {{ $toneClass($latestOverallStatus['tone']) }}">
                                        {{ $latestOverallStatus['label'] }}
                                    </span>
                                </div>

                                <div class="aq-activity-values">
                                    <div class="aq-activity-value">
                                        <span>{{ __('ui.temp_short') }}</span>
                                        <strong>{{ $formatMetric($latestOverall->water_temperature, 1, ' C') }}</strong>
                                    </div>
                                    <div class="aq-activity-value">
                                        <span>pH</span>
                                        <strong>{{ $formatMetric($latestOverall->ph, 1) }}</strong>
                                    </div>
                                    <div class="aq-activity-value">
                                        <span>DO</span>
                                        <strong>{{ $formatMetric($latestOverall->dissolved_oxygen, 1, ' mg/L') }}</strong>
                                    </div>
                                    <div class="aq-activity-value">
                                        <span>Turbidity</span>
                                        <strong>{{ $formatMetric($latestOverall->turbidity_ntu, 1, ' NTU') }}</strong>
                                    </div>
                                    <div class="aq-activity-value">
                                        <span>EC</span>
                                        <strong>{{ $formatMetric($latestOverall->ec_s_m, 4, ' us/m') }}</strong>
                                    </div>
                                    <div class="aq-activity-value">
                                        <span>TDS</span>
                                        <strong>{{ $formatMetric($latestOverall->tds_ppm, 0, ' ppm') }}</strong>
                                    </div>
                                    <div class="aq-activity-value">
                                        <span>ORP</span>
                                        <strong>{{ $formatMetric($latestOverall->orp_mv, 0, ' mV') }}</strong>
                                    </div>
                                </div>

                                <div class="aq-focus-actions" style="margin-top: 12px;">
                                    <a href="{{ route('devices.show', $latestOverall->device->id) }}" class="aq-btn-inline aq-btn-inline-primary">
                                        {{ __('ui.view_all_params') }}
                                    </a>
                                </div>
                            </article>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <div id="createDeviceModal" class="aq-modal">
        <div class="aq-modal-card">
            <div class="aq-modal-head">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-[#EAF8E8] text-[#0AB600]">
                        <i class="fa-solid fa-microchip text-sm"></i>
                    </span>
                    <h3>{{ __('ui.add_new_device') }}</h3>
                </div>
                <button type="button" class="aq-modal-close" onclick="closeCreateDeviceModal()">x</button>
            </div>

            <form action="{{ route('devices.store') }}" method="POST">
                @csrf

                <div class="aq-modal-grid">
                    <div class="aq-modal-field">
                        <label for="createName">{{ __('ui.device_name') }} <span class="text-red-500">*</span></label>
                        <input type="text" id="createName" name="name" placeholder="e.g. Buoy A1" required>
                    </div>

                    <div class="aq-modal-field">
                        <label for="createLocation">{{ __('ui.location') }}</label>
                        <input type="text" id="createLocation" name="location" placeholder="e.g. Pond Zone 1">
                    </div>

                    <div class="aq-modal-field">
                        <label for="createDescription">{{ __('ui.description') }}</label>
                        <textarea id="createDescription" name="description" rows="3" placeholder="Catatan opsional mengenai perangkat..."></textarea>
                    </div>
                </div>

                <div class="aq-modal-actions">
                    <button type="button" class="aq-modal-cancel" onclick="closeCreateDeviceModal()">{{ __('ui.cancel') }}</button>
                    <button type="submit" class="aq-modal-submit">
                        <i class="fa-solid fa-plus mr-1"></i> {{ __('ui.save_device') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="editModal" class="aq-modal">
        <div class="aq-modal-card">
            <div class="aq-modal-head">
                <h3>{{ __('ui.edit_device') }}</h3>
                <button type="button" class="aq-modal-close" onclick="closeEditModal()">x</button>
            </div>

            <form id="editDeviceForm" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_to" value="dashboard">

                <div class="aq-modal-grid">
                    <div class="aq-modal-field">
                        <label for="editName">{{ __('ui.device_name') }} <span class="text-red-500">*</span></label>
                        <input type="text" id="editName" name="name" required>
                    </div>

                    <div class="aq-modal-field">
                        <label for="editCode">{{ __('ui.device_code') }} <span class="text-xs font-normal text-gray-400">(unik & permanen)</span></label>
                        <input type="text" id="editCode" readonly style="background: #F3F4F6; color: #4B5563; font-family: monospace; cursor: not-allowed;">
                    </div>

                    <div class="aq-modal-field">
                        <label for="editLocation">{{ __('ui.location') }}</label>
                        <input type="text" id="editLocation" name="location">
                    </div>

                    <div class="aq-modal-field">
                        <label for="editDescription">{{ __('ui.description') }}</label>
                        <textarea id="editDescription" name="description" rows="4"></textarea>
                    </div>
                </div>

                <div class="aq-modal-actions">
                    <button type="button" class="aq-modal-cancel" onclick="closeEditModal()">{{ __('ui.cancel') }}</button>
                    <button type="submit" class="aq-modal-submit">{{ __('ui.save_changes') }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCreateDeviceModal() {
            const modal = document.getElementById('createDeviceModal');
            if (modal) {
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                setTimeout(() => document.getElementById('createName')?.focus(), 50);
            }
        }

        function closeCreateDeviceModal() {
            const modal = document.getElementById('createDeviceModal');
            if (modal) {
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            }
        }

        function openEditModal(payload) {
            const modal = document.getElementById('editModal');
            const form = document.getElementById('editDeviceForm');

            form.action = `/user/devices/${payload.id}`;
            document.getElementById('editName').value = payload.name ?? '';
            document.getElementById('editCode').value = payload.device_code ?? '';
            document.getElementById('editLocation').value = payload.location ?? '';
            document.getElementById('editDescription').value = payload.description ?? '';

            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        document.getElementById('createDeviceModal')?.addEventListener('click', function (event) {
            if (event.target.id === 'createDeviceModal') {
                closeCreateDeviceModal();
            }
        });

        document.getElementById('editModal')?.addEventListener('click', function (event) {
            if (event.target.id === 'editModal') {
                closeEditModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeCreateDeviceModal();
                closeEditModal();
            }
        });

        @if(request()->has('open_create'))
            openCreateDeviceModal();
        @endif

        const heroVideo = document.querySelector('.aq-hero-video video');

        if (heroVideo) {
            heroVideo.muted = true;
            const playAttempt = heroVideo.play();

            if (playAttempt && typeof playAttempt.catch === 'function') {
                playAttempt.catch(() => {});
            }
        }

        const trendCanvas = document.getElementById('qualityTrendChart');
        const trendLabels = @json($trendLabels);
        const trendTemperature = @json($trendTemperature);
        const trendPh = @json($trendPh);
        const trendOxygen = @json($trendOxygen);

        if (trendCanvas && trendLabels.length > 0 && typeof Chart !== 'undefined') {
            new Chart(trendCanvas, {
                type: 'line',
                data: {
                    labels: trendLabels,
                    datasets: [
                        {
                            label: '{{ __('ui.water_temp') }}',
                            data: trendTemperature,
                            borderColor: '#0AB600',
                            backgroundColor: 'rgba(10, 182, 0, 0.10)',
                            borderWidth: 2.5,
                            pointRadius: 3,
                            pointHoverRadius: 4,
                            tension: 0.38,
                            fill: false
                        },
                        {
                            label: 'pH',
                            data: trendPh,
                            borderColor: '#0284C7',
                            backgroundColor: 'rgba(2, 132, 199, 0.12)',
                            borderWidth: 2.5,
                            pointRadius: 3,
                            pointHoverRadius: 4,
                            tension: 0.38,
                            fill: false
                        },
                        {
                            label: 'DO',
                            data: trendOxygen,
                            borderColor: '#10B981',
                            backgroundColor: 'rgba(16, 185, 129, 0.14)',
                            borderWidth: 2.5,
                            pointRadius: 3,
                            pointHoverRadius: 4,
                            tension: 0.38,
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#111827',
                            padding: 12,
                            titleFont: {
                                family: 'Plus Jakarta Sans'
                            },
                            bodyFont: {
                                family: 'Plus Jakarta Sans'
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: '#62738a'
                            }
                        },
                        y: {
                            grid: {
                                color: 'rgba(16, 36, 62, 0.08)'
                            },
                            ticks: {
                                color: '#62738a'
                            }
                        }
                    }
                }
            });
        }

        // ─────────────────────────────────────────────────────────────
        // 🚨 AquaSmart Audio Siren & Push Notification UI Controller
        // ─────────────────────────────────────────────────────────────
        function toggleAquaSound() {
            if (!window.AquaAlert) return;
            window.AquaAlert.setSoundEnabled(!window.AquaAlert.soundEnabled);
        }

        function updateAlertUI(detail) {
            const btnSound = document.getElementById('btnSoundToggle');
            const txtSound = document.getElementById('txtSoundToggle');
            const iconSound = document.getElementById('iconSoundToggle');

            const btnPush = document.getElementById('btnPushPermission');
            const txtPush = document.getElementById('txtPushPermission');

            const emergencyBanner = document.getElementById('aquaEmergencyBanner');
            const emergencyTitle = document.getElementById('emergencyTitle');
            const emergencyDesc = document.getElementById('emergencyDesc');
            const emergencyLink = document.getElementById('emergencyDeviceLink');

            // Sound button state
            if (btnSound && txtSound && iconSound) {
                if (detail.soundEnabled) {
                    btnSound.classList.add('active');
                    if (detail.isAlarmPlaying) {
                        btnSound.classList.add('playing');
                        txtSound.textContent = '{{ __('ui.stop_alarm') }}';
                        iconSound.className = 'fa-solid fa-volume-high text-red-600 animate-pulse';
                    } else {
                        btnSound.classList.remove('playing');
                        txtSound.textContent = '{{ __('ui.sound_active') }}';
                        iconSound.className = 'fa-solid fa-volume-high text-emerald-600';
                    }
                } else {
                    btnSound.classList.remove('active', 'playing');
                    txtSound.textContent = '{{ __('ui.sound_muted') }}';
                    iconSound.className = 'fa-solid fa-volume-xmark text-slate-400';
                }
            }

            // Push notification button state
            if (btnPush && txtPush) {
                const perm = detail.notificationPermission;
                if (perm === 'granted') {
                    btnPush.classList.add('active');
                    btnPush.classList.remove('text-red-700', 'bg-red-50', 'border-red-200');
                    txtPush.textContent = '{{ __('ui.push_active') }}';
                    btnPush.onclick = null;
                } else if (perm === 'denied') {
                    btnPush.classList.remove('active');
                    btnPush.classList.add('text-red-700', 'bg-red-50', 'border-red-200');
                    txtPush.textContent = '{{ __('ui.push_blocked') }}';
                } else if (perm === 'unsupported') {
                    btnPush.style.display = 'none';
                } else {
                    btnPush.classList.remove('active');
                    txtPush.textContent = '{{ __('ui.enable_push') }}';
                }
            }

            // Emergency banner display
            if (emergencyBanner && detail.criticalAlerts && detail.criticalAlerts.length > 0) {
                const alert = detail.criticalAlerts[0];
                emergencyBanner.classList.add('show');
                if (emergencyTitle) {
                    emergencyTitle.textContent = `{{ __('ui.risk_critical') }}: ${alert.deviceName} (${alert.deviceCode})`;
                }
                if (emergencyDesc) {
                    emergencyDesc.textContent = `Lokasi: ${alert.location} — Masalah terdeteksi: ${alert.issues.join(' · ')}. Segera lakukan intervensi atau nyalakan aerator.`;
                }
                if (emergencyLink && alert.deviceId) {
                    emergencyLink.href = `/user/devices/${alert.deviceId}`;
                }
            } else if (emergencyBanner && (!detail.criticalAlerts || detail.criticalAlerts.length === 0)) {
                emergencyBanner.classList.remove('show');
            }
        }

        window.addEventListener('aqua:state-changed', (e) => {
            updateAlertUI(e.detail);
        });

        // Initialize with initial server-rendered device cards
        document.addEventListener('DOMContentLoaded', () => {
            @php
                $initialServerDevices = $deviceCards->map(function ($c) {
                    return [
                        'device' => [
                            'id' => $c['device']->id,
                            'name' => $c['device']->name,
                            'device_code' => $c['device']->device_code,
                            'location' => $c['device']->location,
                        ],
                        'reading' => $c['reading'] ? [
                            'id' => $c['reading']->id,
                            'reading_time' => optional($c['reading']->reading_time)->format('Y-m-d H:i:s'),
                            'water_temperature' => $c['reading']->water_temperature,
                            'ph' => $c['reading']->ph,
                            'dissolved_oxygen' => $c['reading']->dissolved_oxygen,
                            'turbidity_ntu' => $c['reading']->turbidity_ntu,
                            'risk_level' => $c['reading']->risk_level,
                            'tds_ppm' => $c['reading']->tds_ppm,
                            'ec_s_m' => $c['reading']->ec_s_m,
                            'orp_mv' => $c['reading']->orp_mv,
                        ] : null,
                    ];
                })->values();
            @endphp

            const initialData = @json($initialServerDevices);
            if (window.AquaAlert && initialData.length > 0) {
                const alerts = window.AquaAlert.evaluateTelemetry(initialData);
                if (alerts.length > 0) {
                    window.AquaAlert.processLiveAlerts(alerts);
                }
            }

            // Sync initial button states
            if (window.AquaAlert) {
                updateAlertUI({
                    soundEnabled: window.AquaAlert.soundEnabled,
                    isAlarmPlaying: window.AquaAlert.isAlarmPlaying,
                    notificationPermission: window.AquaAlert.notificationPermission,
                    criticalAlerts: window.AquaAlert.criticalReadings
                });
            }

            // ── Laravel Echo / Reverb WebSockets for Dashboard ──
            const connectDashboardEcho = () => {
                if (window.Echo) {
                    const userId = {{ Auth::id() }};
                    console.log('[Echo:Dashboard] Subscribing to telemetry.user.' + userId);

                    window.Echo.channel('telemetry.user.' + userId)
                        .listen('.TelemetryReceived', (data) => {
                            console.log('[Echo:Dashboard] Telemetry packet received:', data);
                            handleDashboardTelemetry(data);
                        });
                } else {
                    setTimeout(connectDashboardEcho, 1000);
                }
            };
            connectDashboardEcho();

            function handleDashboardTelemetry(data) {
                if (!data || !data.device) return;

                const deviceId = data.device.id;
                const reading = data.reading || {};

                // 1. Process alerts via AquaAlert if critical
                if (window.AquaAlert) {
                    const liveItem = [{
                        device: {
                            id: data.device.id,
                            name: data.device.name,
                            device_code: data.device.device_code,
                            location: data.device.location || '',
                        },
                        reading: {
                            id: reading.id,
                            reading_time: reading.reading_time,
                            water_temperature: reading.water_temperature,
                            ph: reading.ph,
                            dissolved_oxygen: reading.dissolved_oxygen,
                            turbidity_ntu: reading.turbidity_ntu,
                            risk_level: reading.risk_level,
                            tds_ppm: reading.tds_ppm,
                            ec_s_m: reading.ec_s_m,
                            orp_mv: reading.orp_mv,
                        }
                    }];
                    const alerts = window.AquaAlert.evaluateTelemetry(liveItem);
                    if (alerts.length > 0) {
                        window.AquaAlert.processLiveAlerts(alerts);
                    }
                }

                // 2. Update device card on dashboard
                const card = document.getElementById('dashboard-device-card-' + deviceId);
                if (card) {
                    card.classList.add('ring-2', 'ring-emerald-400', 'bg-emerald-50/20');
                    setTimeout(() => card.classList.remove('ring-2', 'ring-emerald-400', 'bg-emerald-50/20'), 1500);

                    const timeEl = document.getElementById('dashboard-device-time-' + deviceId);
                    if (timeEl) timeEl.textContent = 'Baru saja (Real-Time)';

                    const pill = document.getElementById('dashboard-device-pill-' + deviceId);
                    if (pill) {
                        pill.className = 'aq-pill aq-pill-good';
                        pill.textContent = 'Optimal (Live)';
                    }

                    const metricsEl = document.getElementById('dashboard-device-metrics-' + deviceId);
                    if (metricsEl) {
                        const temp = reading.water_temperature !== null && reading.water_temperature !== undefined ? parseFloat(reading.water_temperature).toFixed(1) + ' °C' : '--';
                        const ph = reading.ph !== null && reading.ph !== undefined ? parseFloat(reading.ph).toFixed(1) : '--';
                        const doVal = reading.dissolved_oxygen !== null && reading.dissolved_oxygen !== undefined ? parseFloat(reading.dissolved_oxygen).toFixed(1) + ' mg/L' : '--';
                        const risk = reading.risk_level !== null && reading.risk_level !== undefined ? Math.round(parseFloat(reading.risk_level) * 100) + '%' : '--';

                        metricsEl.innerHTML = `
                            <div class="aq-device-metrics animate-in fade-in duration-300">
                                <div class="aq-device-metric">
                                    <span>{{ __('ui.temp_short') }}</span>
                                    <strong>${temp}</strong>
                                </div>
                                <div class="aq-device-metric">
                                    <span>pH</span>
                                    <strong>${ph}</strong>
                                </div>
                                <div class="aq-device-metric">
                                    <span>DO</span>
                                    <strong>${doVal}</strong>
                                </div>
                                <div class="aq-device-metric">
                                    <span>{{ __('ui.risk') }}</span>
                                    <strong>${risk}</strong>
                                </div>
                            </div>
                        `;
                    }
                }

                // 3. Floating toast
                showDashboardToast(`📡 Telemetri baru diterima dari <strong>${data.device.name}</strong> (${reading.water_temperature ?? '--'}°C, pH ${reading.ph ?? '--'})`);
            }

            function showDashboardToast(msg) {
                let container = document.getElementById('dashboard-toast-container');
                if (!container) {
                    container = document.createElement('div');
                    container.id = 'dashboard-toast-container';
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
                }, 4000);
            }
        });
    </script>
</x-app-layout>
