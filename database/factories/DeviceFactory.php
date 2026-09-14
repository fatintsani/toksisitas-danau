<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Device>
 */
class DeviceFactory extends Factory
{
    protected $model = Device::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Device ' . fake()->city(),
            'device_code' => 'DEV-' . strtoupper(Str::random(6)),
            'description' => fake()->sentence(),
            'location' => fake()->address(),
        ];
    }
}
