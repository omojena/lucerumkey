<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BrainSignalsDataTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('brain_signals_data_types')->insert([
            [
                'name'          => "EEG Independent Leads",
                'createdby'     => 1,
                'lastupdatedby' => 1,
            ],[
                'name'          => "EEG/MEG Multiple leads",
                'createdby'     => 1,
                'lastupdatedby' => 1,
            ]
        ]);
    }
}
