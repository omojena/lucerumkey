<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LevelUnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('level_units')->insert([
            [
                'name'          => 'mcg',
                'createdby'     => 1,
            ],[
                'name'          => 'mg',
                'createdby'     => 1,
            ],
            [
                'name'          => 'g',
                "createdby"      => 1,
            ],
            [
                'name'          => 'mL',
                "createdby"      => 1,
            ],
            [
                'name'          => 'mg/mL',
                "createdby"      => 1,
            ],
            [
                'name'          => 'g/mL',
                "createdby"      => 1,
            ],
            [
                'name'          => 'u',
                "createdby"      => 1,
            ],
            [
                'name'          => 'mg/kg',
                "createdby"      => 1,
            ],
            [
                'name'          => 'mg/kg/day',
                "createdby"      => 1,
            ]
            ]);
    }
}
