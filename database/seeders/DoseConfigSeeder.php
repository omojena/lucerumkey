<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DoseConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /**Application dose config */
        DB::table('dose_configs')->insert([
            [
                'study_id' => 1,
                'study_config_id' => 1,
                'general_species_id' => 1,
                'general_strain_id' => 1,
                'age' => 1.1,
                'ageunit' => "M",
                'eeguploadtype' => "None" ,
                'ownercompany' => 1                      
            ],[
                'study_id' => 1,
                'study_config_id' => 2,
                'general_species_id' => 1,
                'general_strain_id' => 1, 
                'age' => 1.1,
                'ageunit' => "M",
                'eeguploadtype' => "None",            
                'ownercompany' => 1            
            ]
            
        ]);
    }
}
