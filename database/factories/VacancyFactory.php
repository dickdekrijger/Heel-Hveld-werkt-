<?php

namespace Database\Factories;

use App\Enums\EmploymentType;
use App\Enums\VacancyStatus;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

class VacancyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'sector_id' => fn (array $attrs) => Company::find($attrs['company_id'])?->sector_id,
            'title' => fake()->jobTitle(),
            'employment_type' => EmploymentType::Fulltime,
            'hours_min' => 32,
            'hours_max' => 40,
            'location' => 'Hardinxveld-Giessendam',
            'description' => fake()->paragraphs(3, true),
            'status' => VacancyStatus::Published,
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => VacancyStatus::Draft, 'published_at' => null]);
    }

    public function type(EmploymentType $type): static
    {
        return $this->state(['employment_type' => $type]);
    }
}
