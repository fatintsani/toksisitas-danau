<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Models\Product;
use App\Models\User;
use App\Http\Controllers\UserController;
use App\Http\Controllers\FishFeedingController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\LanguageController;
use App\Models\Device;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    $latestReading = \App\Models\SensorReading::with('device:id,name,device_code,location')
        ->orderBy('reading_time', 'desc')
        ->first();

    return view('welcome', compact('latestReading'));
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/dashboard', [ProductController::class, 'index'])->name('dashboard');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::resource('users', UserController::class);
    Route::get('/admin/dashboard', [ProductController::class, 'index'])->name('admin.dashboard');
});

Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/user/dashboard', function () {
        $user = Auth::user();

        // Gunakan eager loading untuk performa lebih baik
        $devices = $user->devices()
            ->with(['readings' => function($q) {
                $q->latest('reading_time')->limit(3);
            }])
            ->limit(20)
            ->get();

        $deviceIds = $devices->pluck('id');

        $latestReadings = \App\Models\SensorReading::whereIn('device_id', $deviceIds)
            ->with('device:id,name,device_code')
            ->latest('reading_time')
            ->paginate(10);

        $period = request('period', '1h');
        if (! in_array($period, ['1h', '24h', '7d'], true)) {
            $period = '1h';
        }

        $trendStart = match ($period) {
            '24h' => now()->subDay(),
            '7d' => now()->subWeek(),
            default => now()->subHour(),
        };

        $trendReadings = \App\Models\SensorReading::whereIn('device_id', $deviceIds)
            ->with('device:id,name,device_code')
            ->where('reading_time', '>=', $trendStart)
            ->orderBy('reading_time', 'asc')
            ->get();

        return view('user.dashboard', compact('devices', 'latestReadings', 'trendReadings', 'period'));
    })->name('user.dashboard');

    Route::get('/user/manajemen-ikan', [FishFeedingController::class, 'index'])->name('index-fish');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/user/manajemen-ikan/tambah', [FishFeedingController::class, 'create'])->name('create-fish');
    Route::post('/user/manajemen-ikan/tambah', [FishFeedingController::class, 'store'])->name('store-fish');

    Route::get('/user/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::get('/user/devices/create', [DeviceController::class, 'create'])->name('devices.create');
    Route::post('/user/devices', [DeviceController::class, 'store'])->name('devices.store');
    Route::get('/user/devices/{deviceId}', [DeviceController::class, 'show'])->name('devices.show');
    Route::post('/user/devices/{device}/calibration', [DeviceController::class, 'storeCalibration'])->name('devices.calibration.store');
    Route::get('/user/devices/{device}/edit', [DeviceController::class, 'edit'])->name('devices.edit');
    Route::put('/user/devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
    Route::delete('/user/devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');

    Route::get('/user/telemetry/live-status', [DeviceController::class, 'liveTelemetryStatus'])->name('user.telemetry.live-status');

    // Reports & Data Export Center
    Route::get('/user/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('user.reports');
    Route::get('/user/reports/export/csv', [\App\Http\Controllers\ReportController::class, 'exportCsv'])->name('user.reports.export.csv');
    Route::get('/user/reports/export/excel', [\App\Http\Controllers\ReportController::class, 'exportExcel'])->name('user.reports.export.excel');
    Route::get('/user/reports/print-pdf', [\App\Http\Controllers\ReportController::class, 'printPdf'])->name('user.reports.print-pdf');

    // 🤖 AquaSmart AI - Gemini Limnology & Aquaculture Intelligence
    Route::get('/user/ai-consultant', [\App\Http\Controllers\GeminiAiController::class, 'index'])->name('user.ai.index');
    Route::post('/user/ai/chat', [\App\Http\Controllers\GeminiAiController::class, 'chat'])->name('user.ai.chat');
    Route::post('/user/ai/diagnose', [\App\Http\Controllers\GeminiAiController::class, 'diagnose'])->name('user.ai.diagnose');
    Route::post('/user/ai/analyze-anomaly', [\App\Http\Controllers\GeminiAiController::class, 'analyzeAnomaly'])->name('user.ai.analyze-anomaly');
    Route::post('/user/ai/test-connection', [\App\Http\Controllers\GeminiAiController::class, 'testConnection'])->name('user.ai.test-connection');
    Route::post('/user/ai/save-settings', [\App\Http\Controllers\GeminiAiController::class, 'saveSettings'])->name('user.ai.save-settings');

    Route::get('/user/panduan', function () {
        return view('user.guide');
    })->name('user.guide');
    Route::get('/user/guide', function () {
        return redirect()->route('user.guide');
    });

    // Fallback redirect for /devices -> /user/devices
    Route::get('/devices', function () {
        return redirect()->route('devices.index');
    });
});

// Public language switcher
Route::get('/language/{locale}', [LanguageController::class, 'switch'])->name('language.switch');

require __DIR__.'/auth.php';
