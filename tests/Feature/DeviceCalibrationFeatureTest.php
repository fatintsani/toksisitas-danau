<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceCalibration;
use App\Models\SensorReading;
use App\Models\User;
use App\Services\SensorCalibrationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceCalibrationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensor_calibration_service_status_evaluation()
    {
        // 1. Uncalibrated
        $statusNull = SensorCalibrationService::evaluateStatus(null);
        $this->assertEquals('uncalibrated', $statusNull['status']);
        $this->assertEquals('Belum Dikalibrasi', $statusNull['label']);

        // 2. Optimal (< 14 days)
        $calOptimal = new DeviceCalibration([
            'settings' => SensorCalibrationService::defaultSettings(),
            'calibrated_at' => now()->subDays(5),
        ]);
        $statusOptimal = SensorCalibrationService::evaluateStatus($calOptimal);
        $this->assertEquals('optimal', $statusOptimal['status']);
        $this->assertEquals(5, $statusOptimal['days_since']);

        // 3. Attention (14 - 30 days)
        $calAttention = new DeviceCalibration([
            'settings' => SensorCalibrationService::defaultSettings(),
            'calibrated_at' => now()->subDays(20),
        ]);
        $statusAttention = SensorCalibrationService::evaluateStatus($calAttention);
        $this->assertEquals('attention', $statusAttention['status']);
        $this->assertEquals(20, $statusAttention['days_since']);

        // 4. Expired (> 30 days)
        $calExpired = new DeviceCalibration([
            'settings' => SensorCalibrationService::defaultSettings(),
            'calibrated_at' => now()->subDays(45),
        ]);
        $statusExpired = SensorCalibrationService::evaluateStatus($calExpired);
        $this->assertEquals('expired', $statusExpired['status']);
        $this->assertEquals(45, $statusExpired['days_since']);

        // 5. Scheduled in future
        $calScheduled = new DeviceCalibration([
            'settings' => SensorCalibrationService::defaultSettings(),
            'calibrated_at' => now()->addDays(2),
        ]);
        $statusScheduled = SensorCalibrationService::evaluateStatus($calScheduled);
        $this->assertEquals('scheduled', $statusScheduled['status']);
        $this->assertTrue($statusScheduled['is_scheduled']);
    }

    public function test_calculate_one_point_offset()
    {
        // Reference 7.2, current raw 6.8, slope 1.0 => offset +0.4
        $offset = SensorCalibrationService::calculateOnePointOffset('ph', 7.2, 6.8, 1.0);
        $this->assertEquals(0.4, $offset);

        // Reference 25.5, current raw 26.0, slope 1.0 => offset -0.5
        $offsetTemp = SensorCalibrationService::calculateOnePointOffset('water_temperature', 25.5, 26.0, 1.0);
        $this->assertEquals(-0.5, $offsetTemp);
    }

    public function test_user_can_submit_remote_one_point_calibration()
    {
        $user = User::factory()->create(['role' => 'user']);
        $device = Device::create([
            'user_id' => $user->id,
            'name' => 'Device Danau 01',
            'device_code' => 'TEST-LAKE-01',
            'location' => 'Danau Toba Utara',
        ]);

        $response = $this->actingAs($user)->post(route('devices.calibration.remote', $device), [
            'field' => 'ph',
            'reference_value' => 7.25,
            'current_value' => 6.75,
            'slope' => 1.0,
            'calibrated_at' => now()->format('Y-m-d H:i:s'),
            'notes' => 'Kalibrasi sampel lab danau utara',
        ]);

        $response->assertRedirect(route('devices.show', $device));
        $response->assertSessionHas('success');

        $activeCal = $device->activeCalibration()->first();
        $this->assertNotNull($activeCal);
        $this->assertEquals(0.5, $activeCal->settings['ph']['offset']);
        $this->assertEquals(1.0, $activeCal->settings['ph']['slope']);
        // Pastikan sensor lain tetap default
        $this->assertEquals(0.0, $activeCal->settings['dissolved_oxygen']['offset']);
        $this->assertEquals('Kalibrasi sampel lab danau utara', $activeCal->notes);
    }

    public function test_scheduled_calibration_leaves_previous_calibration_active()
    {
        $user = User::factory()->create(['role' => 'user']);
        $device = Device::create([
            'user_id' => $user->id,
            'name' => 'Device Danau 02',
            'device_code' => 'TEST-LAKE-02',
        ]);

        // Buat kalibrasi aktif saat ini
        $initialCal = DeviceCalibration::create([
            'device_id' => $device->id,
            'user_id' => $user->id,
            'settings' => SensorCalibrationService::defaultSettings(),
            'notes' => 'Kalibrasi awal',
            'calibrated_at' => now()->subDay(),
        ]);

        // Submit kalibrasi dijadwalkan besok
        $tomorrow = now()->addDay()->startOfHour();
        $response = $this->actingAs($user)->post(route('devices.calibration.remote', $device), [
            'field' => 'dissolved_oxygen',
            'reference_value' => 6.5,
            'current_value' => 6.0,
            'slope' => 1.0,
            'calibrated_at' => $tomorrow->format('Y-m-d H:i:s'),
            'notes' => 'Jadwal kalibrasi besok',
        ]);

        $response->assertRedirect(route('devices.show', $device));

        // Kalibrasi awal tidak boleh di-deactivate sekarang karena jadwal masih di masa depan
        $initialCal->refresh();
        $this->assertNull($initialCal->deactivated_at);

        // Relasi scheduledCalibration mengembalikan kalibrasi besok
        $scheduled = $device->scheduledCalibration()->first();
        $this->assertNotNull($scheduled);
        $this->assertEquals('Jadwal kalibrasi besok', $scheduled->notes);
    }

    public function test_user_can_reset_calibration_to_factory_defaults()
    {
        $user = User::factory()->create(['role' => 'user']);
        $device = Device::create([
            'user_id' => $user->id,
            'name' => 'Device Danau 03',
            'device_code' => 'TEST-LAKE-03',
        ]);

        // Berikan kalibrasi dengan offset tinggi
        $customSettings = SensorCalibrationService::defaultSettings();
        $customSettings['ph']['offset'] = 1.5;
        DeviceCalibration::create([
            'device_id' => $device->id,
            'user_id' => $user->id,
            'settings' => $customSettings,
            'calibrated_at' => now()->subDays(2),
        ]);

        $response = $this->actingAs($user)->post(route('devices.calibration.reset', $device));
        $response->assertRedirect(route('devices.show', $device));

        $activeCal = $device->activeCalibration()->first();
        $this->assertNotNull($activeCal);
        $this->assertEquals(0.0, $activeCal->settings['ph']['offset']);
        $this->assertEquals(1.0, $activeCal->settings['ph']['slope']);
    }

    public function test_device_show_page_loads_with_calibration_status()
    {
        $user = User::factory()->create(['role' => 'user']);
        $device = Device::create([
            'user_id' => $user->id,
            'name' => 'Device Danau 04',
            'device_code' => 'TEST-LAKE-04',
        ]);

        $response = $this->actingAs($user)->get(route('devices.show', $device));
        $response->assertStatus(200);
        $response->assertSee('Kalibrasi & Kesehatan Sensor', false);
        $response->assertSee('Kalibrasi Cepat 1-Titik (Jarak Jauh)');
        $response->assertSee('Reset ke Default Pabrik');
    }
}
