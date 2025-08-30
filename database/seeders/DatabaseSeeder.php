<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\AnalysisRequest;
use App\Models\AnalysisType;
use App\Models\DoseRoute;
use App\Models\StudyType;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
            $this->call([
                //RoleSeeder::class,
                CompanySeeder::class,
                UserSeeder::class,                
                DataTypeSeeder::class,
                StudyDesignSeeder::class,
                EmailSeeder::class,
                SpecieSeeder::class,
                StudyTypeSeeder::class,
                StrainSeeder::class,
                BiosignalSeeder::class,
                BrainSignalsDataTypeSeeder::class,
                TargetActivitySeeder::class,
                AnalysisTypeSeeder::class,
                EmployeeSeeder::class,
                InvestigationTypeSeeder::class,
                StudyConfigSeeder::class,
                StudySeeder::class,                
                DoseConfigSeeder::class,
                TimePointSeeder::class,                
                GroupSeeder::class,
                SubjectSeeder::class,
                TargetClassSeeder::class,
                TargetSeeder::class,
                CompoundClassSeeder::class,
                CompoundSubclassSeeder::class,
                EffectonSleepSeeder::class,
                CompoundSeeder::class,
                LevelUnitSeeder::class,
                DoseRouteSeeder::class,
                DosageSeeder::class,
                ExperimentalConditionSeeder::class,
                EEGSeeder::class,
                GeneticallyModifiedTypeSeeder::class,
                SubjectAnalysisSeeder::class,
                AnalysisRequestSeeder::class,
                AnalysisSeeder::class,
                ResultFilesSeeder::class,
            ]);
    }
}
