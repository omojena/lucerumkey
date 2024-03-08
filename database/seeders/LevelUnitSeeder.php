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
                'name'          => 'Level1',
                'createdby'     => 1,
            ],[
                'name'          => 'Level2',
                'createdby'     => 1,
            ],
            [
                'name'          => 'level3',
                "createdby"      => 1,
            ]
            ]);
    }
}
