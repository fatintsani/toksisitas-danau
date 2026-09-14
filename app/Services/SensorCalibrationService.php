<?php

namespace App\Services;

use App\Models\DeviceCalibration;

class SensorCalibrationService
{
    public const FIELDS = [
        'water_temperature',
        'ph',
        'dissolved_oxygen',
        'turbidity_ntu',
        'ec_s_m',
        'tds_ppm',
        'orp_mv',
    ];

    public const FIELD_META = [
        'water_temperature' => ['label' => 'Suhu Air', 'unit' => '°C', 'icon' => 'fa-temperature-half', 'color' => '#ef4444'],
        'ph'                => ['label' => 'pH Air', 'unit' => '', 'icon' => 'fa-droplet', 'color' => '#3b82f6'],
        'dissolved_oxygen'  => ['label' => 'Dissolved Oxygen (DO)', 'unit' => 'mg/L', 'icon' => 'fa-wind', 'color' => '#10b981'],
        'turbidity_ntu'     => ['label' => 'Turbidity (Kekeruhan)', 'unit' => 'NTU', 'icon' => 'fa-smog', 'color' => '#f59e0b'],
        'ec_s_m'            => ['label' => 'Electrical Conductivity (EC)', 'unit' => 'µS/cm', 'icon' => 'fa-bolt', 'color' => '#8b5cf6'],
        'tds_ppm'           => ['label' => 'TDS (Padatan Terlarut)', 'unit' => 'ppm', 'icon' => 'fa-vial', 'color' => '#ec4899'],
        'orp_mv'            => ['label' => 'ORP (Redoks)', 'unit' => 'mV', 'icon' => 'fa-atom', 'color' => '#64748b'],
    ];

    public static function defaultSettings(): array
    {
        $default = [];
        foreach (self::FIELDS as $field) {
            $default[$field] = [
                'slope' => 1.0,
                'offset' => 0.0,
            ];
        }
        return $default;
    }

    public static function calculateOnePointOffset(string $field, float $referenceValue, float $currentOrRawValue, float $slope = 1.0): float
    {
        $offset = $referenceValue - ($currentOrRawValue * $slope);
        return round($offset, 6);
    }

    public static function evaluateStatus(?DeviceCalibration $calibration, ?object $latestReading = null): array
    {
        if (!$calibration) {
            return [
                'status'         => 'uncalibrated',
                'label'          => 'Belum Dikalibrasi',
                'badge_class'    => 'bg-slate-50 text-slate-600 border border-slate-200',
                'pill_class'     => 'bg-slate-100 text-slate-700',
                'icon'           => 'fa-circle-question',
                'days_since'     => null,
                'calibrated_at'  => null,
                'next_due_date'  => null,
                'days_remaining' => null,
                'is_scheduled'   => false,
                'recommendation' => 'Perangkat masih menggunakan kalibrasi bawaan pabrik. Disarankan melakukan kalibrasi awal.',
                'sensor_health'  => self::buildSensorHealth(null, $latestReading),
            ];
        }

        $calibratedAt = $calibration->calibrated_at;
        $isScheduled = $calibratedAt && $calibratedAt->isFuture();

        if ($isScheduled) {
            return [
                'status'         => 'scheduled',
                'label'          => 'Kalibrasi Terjadwal',
                'badge_class'    => 'bg-sky-50 text-sky-700 border border-sky-200',
                'pill_class'     => 'bg-sky-100 text-sky-800',
                'icon'           => 'fa-clock',
                'days_since'     => 0,
                'calibrated_at'  => $calibratedAt,
                'next_due_date'  => (clone $calibratedAt)->addDays(30),
                'days_remaining' => 30,
                'is_scheduled'   => true,
                'recommendation' => 'Kalibrasi ini dijadwalkan aktif pada ' . $calibratedAt->format('d M Y H:i') . '.',
                'sensor_health'  => self::buildSensorHealth($calibration, $latestReading),
            ];
        }

        $daysSince = $calibratedAt ? (int) $calibratedAt->diffInDays(now()) : 0;
        $nextDueDate = $calibratedAt ? (clone $calibratedAt)->addDays(30) : now();
        $daysRemaining = (int) now()->diffInDays($nextDueDate, false);

        if ($daysSince < 14) {
            $status = 'optimal';
            $label = 'Terkalibrasi Normal';
            $badgeClass = 'bg-emerald-50 text-emerald-700 border border-emerald-200';
            $pillClass = 'bg-emerald-100 text-emerald-800';
            $icon = 'fa-circle-check';
            $recommendation = 'Kondisi kalibrasi prima (' . $daysSince . ' hari lalu). Akurasi pembacaan probe optimal.';
        } elseif ($daysSince <= 30) {
            $status = 'attention';
            $label = 'Perlu Perhatian';
            $badgeClass = 'bg-amber-50 text-amber-700 border border-amber-200';
            $pillClass = 'bg-amber-100 text-amber-800';
            $icon = 'fa-triangle-exclamation';
            $recommendation = 'Kalibrasi berusia ' . $daysSince . ' hari (sisa ' . max(0, $daysRemaining) . ' hari). Disarankan menjadwalkan pengecekan probe.';
        } else {
            $status = 'expired';
            $label = 'Kedaluwarsa (Kritis)';
            $badgeClass = 'bg-rose-50 text-rose-700 border border-rose-200';
            $pillClass = 'bg-rose-100 text-rose-800';
            $icon = 'fa-circle-xmark';
            $recommendation = 'Kalibrasi telah kedaluwarsa (' . $daysSince . ' hari lalu). Probe rentan drift, segera lakukan kalibrasi ulang.';
        }

        return [
            'status'         => $status,
            'label'          => $label,
            'badge_class'    => $badgeClass,
            'pill_class'     => $pillClass,
            'icon'           => $icon,
            'days_since'     => $daysSince,
            'calibrated_at'  => $calibratedAt,
            'next_due_date'  => $nextDueDate,
            'days_remaining' => $daysRemaining,
            'is_scheduled'   => false,
            'recommendation' => $recommendation,
            'sensor_health'  => self::buildSensorHealth($calibration, $latestReading),
        ];
    }

    private static function buildSensorHealth(?DeviceCalibration $calibration, ?object $latestReading): array
    {
        $health = [];
        $rawValues = [];
        if ($latestReading) {
            if (is_array($latestReading->raw_values ?? null)) {
                $rawValues = $latestReading->raw_values;
            } elseif (is_string($latestReading->raw_values ?? null)) {
                $decoded = json_decode($latestReading->raw_values, true);
                if (is_array($decoded)) {
                    $rawValues = $decoded;
                }
            }
        }

        foreach (self::FIELDS as $field) {
            $setting = $calibration?->settings[$field] ?? ['slope' => 1.0, 'offset' => 0.0];
            $slope = (float) ($setting['slope'] ?? 1.0);
            $offset = (float) ($setting['offset'] ?? 0.0);

            $currentVal = $latestReading?->$field ?? null;
            $rawVal = $rawValues[$field] ?? $currentVal;

            $isDefault = (abs($slope - 1.0) < 0.00001 && abs($offset) < 0.00001);
            $isDriftSuspected = ($slope < 0.75 || $slope > 1.35 || abs($offset) > 100);

            if ($isDefault) {
                $condStatus = 'default';
                $condLabel = 'Default Pabrik';
                $condClass = 'text-slate-500 bg-slate-50 border-slate-200';
            } elseif ($isDriftSuspected) {
                $condStatus = 'drift';
                $condLabel = 'Koreksi Tinggi';
                $condClass = 'text-amber-700 bg-amber-50 border-amber-200';
            } else {
                $condStatus = 'calibrated';
                $condLabel = 'Terkalibrasi';
                $condClass = 'text-emerald-700 bg-emerald-50 border-emerald-200';
            }

            $health[$field] = [
                'meta'             => self::FIELD_META[$field] ?? ['label' => $field, 'unit' => '', 'icon' => 'fa-cube', 'color' => '#64748b'],
                'slope'            => $slope,
                'offset'           => $offset,
                'condition_status' => $condStatus,
                'condition_label'  => $condLabel,
                'condition_class'  => $condClass,
                'current_value'    => $currentVal,
                'raw_value'        => $rawVal,
            ];
        }

        return $health;
    }

    public static function normalizeSettings(array $settings): array
    {
        $normalized = [];

        foreach (self::FIELDS as $field) {
            $input = $settings[$field] ?? [];
            $slope = isset($input['slope']) && $input['slope'] !== '' ? (float) $input['slope'] : 1.0;
            $offset = isset($input['offset']) && $input['offset'] !== '' ? (float) $input['offset'] : 0.0;

            if ($slope <= 0 || $slope > 10 || $offset < -10000 || $offset > 10000) {
                abort(422, "Koefisien kalibrasi {$field} tidak valid.");
            }

            $normalized[$field] = [
                'slope' => $slope,
                'offset' => $offset,
            ];
        }

        return $normalized;
    }

    public static function apply(array $values, ?DeviceCalibration $calibration): array
    {
        $rawValues = [];

        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $values) || $values[$field] === null) {
                continue;
            }

            $rawValues[$field] = $values[$field];
            $setting = $calibration?->settings[$field] ?? ['slope' => 1, 'offset' => 0];
            $values[$field] = ((float) $values[$field] * (float) ($setting['slope'] ?? 1)) + (float) ($setting['offset'] ?? 0);
        }

        return [$values, $rawValues];
    }
}
