<?php

namespace Database\Factories;

use App\Enums\ActivityAction;
use App\Enums\ActivityResult;
use App\Models\Activity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor' => fake()->name(),
            'action' => ActivityAction::DeviceRenamed,
            'target_type' => ActivityAction::DeviceRenamed->targetType(),
            'target_id' => '7',
            'summary' => 'Renamed to nas',
            'result' => ActivityResult::Succeeded,
        ];
    }
}
