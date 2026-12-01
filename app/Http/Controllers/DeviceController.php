<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Http\Requests\StoreDeviceRequest;
use App\Models\SensorReading;
use App\Models\DeviceCalibration;
use App\Services\SensorCalibrationService;
use Illuminate\Support\Facades\DB;

class DeviceController extends Controller
{
    public function index()
    {
        $devices = Device::where('user_id', Auth::id())
            ->with(['readings' => function ($q) {
                $q->latest('reading_time')->limit(1);
            }])
            ->latest()
            ->get();

        return view('devices.index', compact('devices'));
    }

    public function create()
    {
        return redirect()->route('devices.index', ['open_create' => 1]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'location' => 'nullable|string|max:255',
        ]);

        $deviceCode = 'DEV-' . strtoupper(\Illuminate\Support\Str::random(8));

        $device = Device::create([
            'device_code' => $deviceCode,
            'name' => $request->name,
            'user_id' => Auth::id(),
            'description' => $request->description,
            'location' => $request->location,
        ]);

        return redirect()->back()
                        ->with([
                            'success' => 'Perangkat ' . $device->name . ' berhasil ditambahkan!',
                            'device_code' => $deviceCode
                        ]);
    }

public function show($deviceId, Request $request)
{
    $device = Device::where('id', $deviceId)
        ->select('id', 'device_code', 'name', 'location', 'description', 'user_id')
        ->firstOrFail();

    if ($device->user_id !== Auth::id()) {
        abort(403, 'Unauthorized');
    }

    $activeCalibration = $device->activeCalibration;
    $calibrations = $device->calibrations()->latest('calibrated_at')->limit(10)->get();

    $chartPeriod = $request->query('chart_period', '1h');
    if (! in_array($chartPeriod, ['1h', '24h', '7d'], true)) {
        $chartPeriod = '1h';
    }

    $chartStart = match ($chartPeriod) {
        '24h' => Carbon::now()->subDay(),
        '7d' => Carbon::now()->subWeek(),
        default => Carbon::now()->subHour(),
    };

    $chartLama = \App\Models\SensorReading::where('device_id', $device->id)
        ->where('reading_time', '>=', $chartStart)
        ->orderBy('reading_time', 'asc')
        ->get();

    $chartBaru = $chartLama;

    $filter = $request->query('filter');
    $filterStart = match ($filter) {
        'daily' => Carbon::now()->subDay(),
        'weekly' => Carbon::now()->subWeek(),
        'monthly' => Carbon::now()->subMonth(),
        'yearly' => Carbon::now()->subYear(),
        default => null,
    };

    $tableReadingLama = \App\Models\SensorReading::where('device_id', $device->id)
        ->when($filterStart, fn ($query) => $query->where('reading_time', '>=', $filterStart))
        ->latest('reading_time')
        ->paginate(20)
        ->withQueryString()
        ->fragment('sensor-table');

    $combinedReadings = $tableReadingLama->setCollection(
        $tableReadingLama->getCollection()
            ->map(function ($reading) {
                return (object) [
                    'reading_time' => $reading->reading_time,
                    'env_temperature' => $reading->env_temperature,
                    'water_temperature' => $reading->water_temperature,
                    'ph' => $reading->ph,
                    'dissolved_oxygen' => $reading->dissolved_oxygen,
                    'turbidity_ntu' => $reading->turbidity_ntu,
                    'ec_s_m' => $reading->ec_s_m,
                    'tds_ppm' => $reading->tds_ppm,
                    'tds_ec_mod' => $reading->tds_ec_mod ?? null,
                    'orp_mv' => $reading->orp_mv,
                    'risk_level' => $reading->risk_level,
                ];
            })
    );

    $latestLama = \App\Models\SensorReading::where('device_id', $device->id)
        ->latest('reading_time')
        ->first();

    $latest = $latestLama ? (object) $latestLama->toArray() : null;

    $thresholds = [
        'ph' => ['min' => 6.5, 'max' => 8.5],
        'water_temperature' => ['min' => 20, 'max' => 30],
        'dissolved_oxygen' => ['min' => 4, 'max' => 10],
        'turbidity_ntu' => ['max' => 5],
        'ec_s_m' => ['max' => 0.005],
        'tds_ppm' => ['max' => 500],
        'orp_mv' => ['min' => 100, 'max' => 500],
    ];

    // === NOTIFIKASI: gabung dari dua sumber ===
    $notifications = [];

    // Dari pembacaan sensor terbaru saja
    $readingsLama = \App\Models\SensorReading::where('device_id', $device->id)
        ->orderBy('reading_time', 'desc')
        ->limit(1)
        ->get();

    foreach ($readingsLama as $r) {
        $timeStr = $r->reading_time->format('d M Y H:i:s');
        if ($r->ph !== null && ($r->ph < $thresholds['ph']['min'] || $r->ph > $thresholds['ph']['max'])) {
            $notifications[] = "pH berada di luar batas normal ({$r->ph}) pada {$timeStr}";
        }
        if ($r->water_temperature !== null && ($r->water_temperature < $thresholds['water_temperature']['min'] || $r->water_temperature > $thresholds['water_temperature']['max'])) {
            $notifications[] = "Suhu air berada di luar batas normal ({$r->water_temperature}°C) pada {$timeStr}";
        }
        if ($r->dissolved_oxygen !== null && $r->dissolved_oxygen < $thresholds['dissolved_oxygen']['min']) {
            $notifications[] = "Oksigen Terlarut rendah ({$r->dissolved_oxygen} mg/L) pada {$timeStr}";
        }
    }

    foreach ($readingsLama as $r) {
        $timeStr = $r->reading_time->format('d M Y H:i:s');
        if ($r->turbidity_ntu !== null && $r->turbidity_ntu > $thresholds['turbidity_ntu']['max']) {
            $notifications[] = "Turbidity tinggi ({$r->turbidity_ntu} NTU) pada {$timeStr}";
        }
        if ($r->ec_s_m !== null && $r->ec_s_m > $thresholds['ec_s_m']['max']) {
            $notifications[] = "Konduktivitas tinggi ({$r->ec_s_m} us/m) pada {$timeStr}";
        }
        if ($r->tds_ppm !== null && $r->tds_ppm > $thresholds['tds_ppm']['max']) {
            $notifications[] = "TDS tinggi ({$r->tds_ppm} PPM) pada {$timeStr}";
        }
        if ($r->orp_mv !== null && ($r->orp_mv < $thresholds['orp_mv']['min'] || $r->orp_mv > $thresholds['orp_mv']['max'])) {
            $notifications[] = "ORP tidak ideal ({$r->orp_mv} mV) pada {$timeStr}";
        }
    }

    return view('devices.show', compact(
        'device',
        'activeCalibration',
        'calibrations',
        'combinedReadings',
        'notifications',
        'chartLama',
        'chartBaru',
        'chartPeriod',
        'latestLama'
    ));
}

public function storeCalibration(Request $request, Device $device)
{
    abort_unless($device->user_id === Auth::id(), 403);

    $rules = [
        'notes' => 'nullable|string|max:1000',
        'calibrated_at' => 'required|date',
    ];

    foreach (SensorCalibrationService::FIELDS as $field) {
        $rules["settings.{$field}.slope"] = 'required|numeric|gt:0|lte:10';
        $rules["settings.{$field}.offset"] = 'required|numeric|between:-10000,10000';
    }

    $validated = $request->validate($rules);
    $settings = SensorCalibrationService::normalizeSettings($validated['settings']);

    DB::transaction(function () use ($device, $settings, $validated) {
        $device->calibrations()->whereNull('deactivated_at')->update([
            'deactivated_at' => now(),
        ]);

        DeviceCalibration::create([
            'device_id' => $device->id,
            'user_id' => Auth::id(),
            'settings' => $settings,
            'notes' => $validated['notes'] ?? null,
            'calibrated_at' => $validated['calibrated_at'],
        ]);
    });

    return redirect()->route('devices.show', $device)->with('success', 'Kalibrasi sensor berhasil disimpan dan akan diterapkan pada data berikutnya.');
}

    public function edit(Device $device)
    {
        abort_unless($device->user_id === Auth::id(), 403, 'Akses tidak diizinkan.');
        return view('devices.edit', compact('device'));
    }

    public function update(Request $request, Device $device)
    {
        abort_unless($device->user_id === Auth::id(), 403, 'Akses tidak diizinkan.');

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'location'    => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        $device->update($validated);

        if ($request->input('redirect_to') === 'index') {
            return redirect()->route('devices.index')
                ->with('success', "Perangkat {$device->name} berhasil diperbarui!");
        }

        if ($request->input('redirect_to') === 'dashboard') {
            return redirect()->route('user.dashboard')
                ->with('success', "Perangkat {$device->name} berhasil diperbarui!");
        }

        return redirect()->route('devices.show', $device->id)
            ->with('success', "Perangkat {$device->name} berhasil diperbarui!");
    }

    public function destroy(Request $request, Device $device)
    {
        abort_unless($device->user_id === Auth::id(), 403, 'Akses tidak diizinkan.');

        $deviceName = $device->name;
        $deviceCode = $device->device_code;

        DB::transaction(function () use ($device) {
            $device->delete();
        });

        $targetRoute = $request->input('redirect_to') === 'dashboard' ? 'user.dashboard' : 'devices.index';

        return redirect()->route($targetRoute)
            ->with('success', "Perangkat {$deviceName} ({$deviceCode}) berhasil dihapus dari sistem.");
    }

    public function latestReadings(Device $device)
    {
        if ($device->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $readings = SensorReading::where('device_id', $device->id)
            ->select('reading_time', 'env_temperature', 'water_temperature', 'ph', 'dissolved_oxygen', 'turbidity_ntu', 'ec_s_m', 'tds_ppm', 'tds_ec_mod', 'orp_mv', 'risk_level')
            ->orderBy('reading_time', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($reading) {
                return [
                    'time' => $reading->reading_time->format('d-m-Y H:i:s'),
                    'env_temperature' => $reading->env_temperature,
                    'water_temperature' => $reading->water_temperature,
                    'ph' => $reading->ph,
                    'do' => $reading->dissolved_oxygen,
                    'turbidity_ntu' => $reading->turbidity_ntu,
                    'ec_s_m' => $reading->ec_s_m,
                    'tds_ppm' => $reading->tds_ppm,
                    'tds_ec_mod' => $reading->tds_ec_mod,
                    'orp_mv' => $reading->orp_mv,
                    'risk' => $reading->risk_level
                ];
            });

        return response()->json($readings);
    }

    /**
     * Return live status of all devices belonging to the authenticated user for real-time alerts.
     */
    public function liveTelemetryStatus()
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $devices = $user->devices()
            ->with(['readings' => function ($q) {
                $q->latest('reading_time')->limit(1);
            }])
            ->get()
            ->map(function ($device) {
                $latest = $device->readings->first();
                return [
                    'device' => [
                        'id' => $device->id,
                        'name' => $device->name,
                        'device_code' => $device->device_code,
                        'location' => $device->location,
                    ],
                    'reading' => $latest ? [
                        'id' => $latest->id,
                        'reading_time' => optional($latest->reading_time)->format('Y-m-d H:i:s'),
                        'time_ago' => optional($latest->reading_time)->diffForHumans(),
                        'env_temperature' => $latest->env_temperature,
                        'water_temperature' => $latest->water_temperature,
                        'ph' => $latest->ph,
                        'dissolved_oxygen' => $latest->dissolved_oxygen,
                        'turbidity_ntu' => $latest->turbidity_ntu,
                        'ec_s_m' => $latest->ec_s_m,
                        'tds_ppm' => $latest->tds_ppm,
                        'tds_ec_mod' => $latest->tds_ec_mod,
                        'orp_mv' => $latest->orp_mv,
                        'risk_level' => $latest->risk_level,
                        'water_quality' => \App\Services\WaterQualityCalculator::evaluate($latest),
                    ] : null,
                ];
            });

        return response()->json([
            'status' => 'success',
            'server_time' => now()->toIso8601String(),
            'devices' => $devices,
        ]);
    }
}
