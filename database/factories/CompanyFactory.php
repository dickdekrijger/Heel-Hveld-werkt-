<?php

namespace Database\Factories;

use App\Enums\CrmStatus;
use App\Enums\Package;
use App\Models\Sector;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'site_id' => fn () => Site::current()->id,
            'name' => fake()->company(),
            'is_verified' => true,
            'crm_status' => CrmStatus::Customer,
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
        return $this->state(['package' => null, 'package_started_at' => null, 'crm_status' => CrmStatus::New]);
    }

    public function prospect(): static
    {
        return $this->state(['package' => null, 'package_started_at' => null, 'crm_status' => CrmStatus::New, 'origin' => 'voorbereid', 'is_verified' => false]);
    }

    public function package(Package $package): static
    {
        return $this->state(['package' => $package]);
    }
}
