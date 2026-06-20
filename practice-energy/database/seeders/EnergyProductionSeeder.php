<?php

namespace Database\Seeders;

use App\Models\EnergyProduction;
use Illuminate\Database\Seeder;

class EnergyProductionSeeder extends Seeder
{
    public function run(): void
    {
        EnergyProduction::truncate();

        $rows = [
            ['region' => 'Азия',   'country' => 'Китай',   'year_2000' => 6.0, 'year_2005' => 4.3, 'year_2010' => 12.3],
            ['region' => 'Европа', 'country' => 'Польша',  'year_2000' => 3.6, 'year_2005' => 9.4, 'year_2010' => 17.1],
            ['region' => 'Европа', 'country' => 'Чехия',   'year_2000' => 4.1, 'year_2005' => 9.3, 'year_2010' => 15.0],
            ['region' => 'Европа', 'country' => 'Румыния', 'year_2000' => 2.2, 'year_2005' => 7.5, 'year_2010' => 12.1],
        ];

        foreach ($rows as $row) {
            EnergyProduction::create($row);
        }
    }
}
