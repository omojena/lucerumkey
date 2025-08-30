<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StudyConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Study config 
     */
    public function run(): void
    {
        
        DB::table('study_configs')->insert([
            [
                'study_id'              => 1,
                'investigationtype_id'  => 1,
                'extraconfig'           => "11",
                'createdby'             => 1,
                'lastupdatedby'         => 1,
                'ownercompany'          => 1,
            ],
            [
                'study_id'              => 1,
                'investigationtype_id'  => 1,
                'extraconfig'           => "11",
                'createdby'             => 1,
                'lastupdatedby'         => 1,
                'ownercompany'          => 1,
            ]

            
        ]);
    }
}
