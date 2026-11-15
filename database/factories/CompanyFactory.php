<?php

namespace Database\Factories;

use App\Enums\Package;
use App\Models\Sector;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'sector_id' => Sector::factory(),
            'email' => fake()->companyEmail(),
            'city' => 'Hardinxveld-Giessendam',
            'latitude' => 51.8276,
            'longitude' => 4.8340,
            'about' => fake()->paragraph(),
            'package' => Package::Small,
            'package_started_at' => now(),
        ];
    }

    public function withoutPackage(): static
    {
        return $this->state(['package' => null, 'package_started_at' => null]);
    }

    public function package(Package $package): static
    {
        return $this->state(['package' => $package]);
    }
}
