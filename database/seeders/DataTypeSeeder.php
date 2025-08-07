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
                'name'          => "ECG",
                'createdby'     => 1,
                'lastupdatedby' => 1,
            ],[
                'name'          => "Cardiovascular",
                'createdby'     => 1,
                'lastupdatedby' => 1
            ]                      
        ]);
    }
}
