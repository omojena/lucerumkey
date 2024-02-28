<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('groups')->insert([
        [
            'name'          => 'groups',
            "study_id"      => 1,
            "index"         => 1,
            'createdby'     => 1,
            'ownercompany'  => 1,
        ],[
            'name'          => 'groups2',
            "study_id"      => 1,
            "index"         => 2,
            'createdby'     => 1,
            'ownercompany'  => 1,
        ],
        [
            'name'          => 'groups',
            "study_id"      => 2,
            "index"         => 1,
            'createdby'     => 1,
            'ownercompany'  => 1,
        ],[
            'name'          => 'groups2',
            "study_id"      => 2,
            "index"         => 2,
            'createdby'     => 1,
            'ownercompany'  => 1,
        ],
        [
            'name'          => 'groups',
            "study_id"      => 2,
            "index"         => 3,
            'createdby'     => 1,
            'ownercompany'  => 1,
        ],[
            'name'          => 'groups2',
            "study_id"      => 2,
            "index"         => 4,
            'createdby'     => 1,
            'ownercompany'  => 1,
        ],[
            'name'          => 'groups',
            "study_id"      => 2,
            "index"         => 5,
            'createdby'     => 1,
            'ownercompany'  => 1,
        ]
        ]);
    }
}
