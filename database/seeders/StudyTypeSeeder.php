<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StudyTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('study_types')->insert([
            
            [
                'name' => 'Single Channel',
                'target_activity' =>"[1,2,3]",
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ], 
            [
                'name' => 'Topographic',
                'target_activity' =>"[1,2,3]",
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ]                       
        ]);
    }

    /*[
                'name' => 'Spectral(EGG)',
                'target_activity' =>"[1,2,3]",
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ],
            [
                'name' => 'PCA(EEG)',
                'target_activity' =>"[1,2,3]",
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ],
            [
                'name' => 'LDA(EEG)',
                'target_activity' =>1,
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ],
            [
                'name' => 'Seizure risk',
                'target_activity' =>"[1,2,3]",
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ],
            [
                'name' => 'Sleep Scoring',
                'target_activity' =>"[1,2,3]",
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ],*//*[
                'name' => 'Spectral(EGG)',
                'target_activity' =>"[1,2,3]",
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ],
            [
                'name' => 'PCA(EEG)',
                'target_activity' =>"[1,2,3]",
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ],
            [
                'name' => 'LDA(EEG)',
                'target_activity' =>1,
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ],
            [
                'name' => 'Seizure risk',
                'target_activity' =>"[1,2,3]",
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ],
            [
                'name' => 'Sleep Scoring',
                'target_activity' =>"[1,2,3]",
                'createdby'  => 1,
                'ownercompany' => 1,
                'lastupdatedby' => 1  
            ],*/
}
