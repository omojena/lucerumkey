<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BiosignalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('biosignals')->insert([
            [
                'name'          => "Temperature",
                'createdby'     => 1,
                'lastupdatedby' => 1,
            ]
        ]);
    }
}
