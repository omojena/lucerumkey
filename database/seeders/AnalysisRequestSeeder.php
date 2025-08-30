<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnalysisRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('analysis_requests')->insert([
            [
                'study_id' => 1,
                'studyversion' => 1,
                'configuration' => '1',
                'invalid' => 'false',
                'createdby' => 1,
                'ownercompany' => 1,
            ]
        ]);
    }
}
