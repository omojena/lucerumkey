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
                'type_id' => 1,
                'config_id' => 1,
                'design_id' => 1,
                'datatype_id'   => "1,2,3",
                'createdby'     => 1,
                'ownercompany'  => 1,
                'state' => 'Data entered',
                'name' => 'study1',
                "uid" => "uid_study1",
                "version" => 0,
            ],[
                'type_id' => 2,
                'config_id' => 1,
                'design_id' => 1,
                'datatype_id'   => "1,2,3",
                'createdby'     => 1,
                'ownercompany'  => 1,
                'state' => 'Data entered',
                'name' => 'study2',
                "uid" => "uid_study2",
                "version" => 0,
            ]
        ]);
    }
}
