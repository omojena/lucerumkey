<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnalysisSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('analyses')->insert([
            [
                'request_id'    => 1,
                'state'         => 'Empty',
                'createdby'     => 1,
                'lastupdatedby' => 1,
                'ownercompany'  => 1,
            ]
        ]);
    }
}
