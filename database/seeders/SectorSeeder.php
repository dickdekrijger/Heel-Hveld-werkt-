<?php

namespace Database\Seeders;

use App\Models\Sector;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SectorSeeder extends Seeder
{
    public function run(): void
    {
        $sectors = (require database_path('data/demo.php'))['sectors'];

        foreach ($sectors as $position => $name) {
            Sector::updateOrCreate(['slug' => Str::slug(str_replace('&', '', $name))], ['name' => $name, 'position' => $position]);
        }
    }
}
