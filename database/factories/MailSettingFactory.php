<?php

namespace Database\Factories;

use App\Models\MailSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MailSetting>
 */
class MailSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'host' => 'smtp.example.test',
            'port' => 587,
            'username' => 'postmaster@example.test',
            'password' => 'smtp-secret',
            'from_address' => 'headscale@example.test',
            'from_name' => 'Headscale UI',
            'digest_to' => 'admin@example.test',
            'digest_days' => 14,
        ];
    }
}
