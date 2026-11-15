<?php

namespace Database\Factories;

use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SiteFactory extends Factory
{
    public function definition(): array
    {
        $place = fake()->unique()->city();

        return [
            'name' => "Heel {$place} Werkt",
            'domain' => 'heel'.Str::slug($place, '').'werkt.test',
            'municipality' => $place,
            'province' => 'Zuid-Holland',
            'place_kind' => 'stad',
            'email' => 'info@'.Str::slug($place).'.test',
            'partners' => Site::defaultPartners($place),
        ];
    }
}
