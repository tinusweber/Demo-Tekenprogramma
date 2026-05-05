<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            [
                'name' => 'Wandcontactdoos',
                'category' => 'Elektra',
                'icon' => 'outlet',
                'default_width_cm' => 8,
                'default_height_cm' => 8,
                'unit_price' => 12.50,
                'description' => 'Universeel aansluitpunt voor wandmontage.',
            ],
            [
                'name' => 'Lichtpunt',
                'category' => 'Verlichting',
                'icon' => 'light',
                'default_width_cm' => 12,
                'default_height_cm' => 12,
                'unit_price' => 18.00,
                'description' => 'Aanduiding voor plafond-, wand- of armatuurpositie.',
            ],
            [
                'name' => 'Sensor',
                'category' => 'Detectie',
                'icon' => 'sensor',
                'default_width_cm' => 10,
                'default_height_cm' => 10,
                'unit_price' => 45.00,
                'description' => 'Generiek detectiepunt voor beweging, klimaat of status.',
            ],
            [
                'name' => 'Camera',
                'category' => 'Beveiliging',
                'icon' => 'camera',
                'default_width_cm' => 14,
                'default_height_cm' => 10,
                'unit_price' => 125.00,
                'description' => 'Camerapositie met aanpasbare kijkrichting via rotatie.',
            ],
            [
                'name' => 'Meterkast',
                'category' => 'Infrastructuur',
                'icon' => 'cabinet',
                'default_width_cm' => 70,
                'default_height_cm' => 35,
                'unit_price' => 350.00,
                'description' => 'Hoofd- of verdeelpunt voor technische installaties.',
            ],
            [
                'name' => 'Laadpunt',
                'category' => 'Energie',
                'icon' => 'charger',
                'default_width_cm' => 24,
                'default_height_cm' => 16,
                'unit_price' => 899.00,
                'description' => 'Laadvoorziening voor voertuig, materieel of accu-opslag.',
            ],
            [
                'name' => 'Router',
                'category' => 'Netwerk',
                'icon' => 'router',
                'default_width_cm' => 22,
                'default_height_cm' => 16,
                'unit_price' => 95.00,
                'description' => 'Netwerkapparaat of centraal communicatiepunt.',
            ],
            [
                'name' => 'Kabelgoot',
                'category' => 'Traject',
                'icon' => 'trunking',
                'default_width_cm' => 100,
                'default_height_cm' => 12,
                'unit_price' => 7.50,
                'description' => 'Lineair materiaal voor kabelrouting of montagebanen.',
            ],
        ];

        foreach ($products as $index => $product) {
            Product::updateOrCreate(
                ['name' => $product['name']],
                $product + [
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
