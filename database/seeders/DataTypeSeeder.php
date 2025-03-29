<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DataTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('data_types')->insert([
            [
                'name'          => "QEEG",
                'createdby'     => 1,
                'lastupdatedby' => 1,
            ],
            [
                'name'          => "Sleep - Vigilance",
                'createdby'     => 1,
                'lastupdatedby' => 1,
            ],
            [
                'name'          => "ECG",
                'createdby'     => 1,
                'lastupdatedby' => 1,
            ],
            [
                'name'          => "Biosignals",
                'createdby'     => 1,
                'lastupdatedby' => 1,
            ],
            [
                'name'          => "AI Modelling",
                'createdby'     => 1,
                'lastupdatedby' => 1,
            ],
            
        ]);
    }
}
