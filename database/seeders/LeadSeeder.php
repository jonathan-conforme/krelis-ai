<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Lead;

class LeadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
  public function run(): void
    {
        $leads = [
            ['nombre' => 'Fuente Virgen', 'telefono' => '0991480433', 'telefono_adicional' => '0979871276', 'correo' => 'yzambrano1314070754@gmail.com'],
            ['nombre' => 'Blueplanter', 'telefono' => '0969069597', 'ciudad' => 'Cotacachi'],
            ['nombre' => 'Vitality', 'telefono' => '0998481578', 'telefono_adicional' => '0979813002'],
            ['nombre' => 'Agua Bla Vann', 'telefono' => '0967019566', 'ciudad' => 'Cuenca', 'direccion' => 'Sector Ochoa León'],
            ['nombre' => 'Agua Rodeo', 'telefono' => '0994600872', 'telefono_adicional' => '0961689416', 'ciudad' => 'Salitre', 'direccion' => 'Av. 24 de Mayo y Piedrahita', 'facebook' => 'https://www.facebook.com/agua.rodeo'],
        ];

        foreach ($leads as $lead) {
            Lead::create($lead);
        }
    }
}
