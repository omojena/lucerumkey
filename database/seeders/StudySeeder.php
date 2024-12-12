<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StudySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('studies')->insert([
            [
                'analysis_type_id' => 1,
                'config_id' => 1,
                'createdby' => 1,
                'ownercompany' => 1,
                'state' => 'Data entered',
                'name' => 'study1',
            ],[
                'createdby' => 1,
                'analysis_type_id' => 1,
                'config_id' => 1,
                'ownercompany' => 1,
                'state' => 'Data entered',
                'name' => 'study2',
            ]
        ]);
    }
}
