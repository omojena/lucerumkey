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
                'name' => 'Spectral(EEG)',
                'target_activity' => "[1,2,3]",
                'createdby' => 1,
                'ownercompany' => 1, 
            ],
            [    
                'name' => 'PCA(EEG)',
                'target_activity' => "[1,2,3]",
                'createdby' => 1,
                'ownercompany' => 1, 
            ],
            [    
                'name' => 'LDA(EEG)',
                'target_activity' => "[1,2,3]",
                'createdby' => 1,
                'ownercompany' => 1, 
            ],
            [    
                'name' => 'Seizure risk',
                'createdby' => 1,
                'target_activity' => "[1,2,3]",
                'ownercompany' => 1, 
            ],
            [    
                'name' => 'Sleep Scoring',
                'createdby' => 1,
                'target_activity' => "[1,2,3]",
                'ownercompany' => 1, 
            ],
            
        ]);
    }
}
