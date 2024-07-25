<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StrainSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('strains')->insert([
            [
                'name' => 'C57BL/6',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'BALB/c',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'DBA/2',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Sprague-Dawley',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Wistar',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Long-Evans',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Beagle',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Labrador Retriever',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Golden Retriever',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'German Shepherd',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Rhesus Macaque',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Cynomolgus Macaque',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Common Marmoset',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Yorkshire',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Landrace',
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Duroc',
                'createdby' => 1,
                'ownercompany' => 1
            ]
        ]);    
    }
}
