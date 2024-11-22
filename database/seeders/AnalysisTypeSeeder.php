<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnalysisTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('analysis_types')->insert([
            [
                'name'          => "one",
                'createdby'     => 1,
                'lastupdatedby' => 1,
            ]
        ]);
    }
}
