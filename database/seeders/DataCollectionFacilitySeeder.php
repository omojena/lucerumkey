<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DataCollectionFacilitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
        DB::table('data_collection_facilities')->insert([
            [
                'name'          => "EEG Independent Leads",
                'createdby'     => 1,
                'lastupdatedby' => 1,
                'ownercompany'  => 1,
            ],[
                'name'          => "EEG/MEG Multiple leads",
                'createdby'     => 1,
                'lastupdatedby' => 1,
                'ownercompany'  => 1,
            ]
        ]);
    }
}
