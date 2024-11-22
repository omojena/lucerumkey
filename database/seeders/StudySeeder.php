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
                //'type_id' => 1,
                'analysis_type_id' => 1,
                'createdby' => 1,
                'ownercompany' => 1,
                'state' => 'Data entered',
                'name' => 'study1',
                'channeltype' => 'true',
                //'locked_by' => 1,
            ],[
                //'type_id' => 1,
                'createdby' => 1,
                'analysis_type_id' => 1,
                'ownercompany' => 1,
                'state' => 'Data entered',
                'name' => 'study2',
                'channeltype' => 'true',
                //'locked_by' => 1,
            ]
        ]);
    }
}
