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
                'specie_id' => 1,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'BALB/c',
                'specie_id' => 1,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'DBA/2',
                'specie_id' => 1,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Sprague-Dawley',
                'specie_id' => 2,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Wistar',
                'specie_id' => 2,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Long-Evans',
                'specie_id' => 2,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Beagle',
                'specie_id' => 3,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            /*[
                'name' => 'Labrador Retriever',
                'specie_id' => 3,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Golden Retriever',
                'specie_id' => 3,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'German Shepherd',
                'specie_id' => 3,
                'createdby' => 1,
                'ownercompany' => 1
            ],*/
            [
                'name' => 'Rhesus Macaque',
                'specie_id' => 4,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Cynomolgus Macaque',
                'specie_id' => 4,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Common Marmoset',
                'specie_id' => 4,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            /*[
                'name' => 'Yorkshire',
                'specie_id' => 5,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Landrace',
                'specie_id' => 5,
                'createdby' => 1,
                'ownercompany' => 1
            ],
            [
                'name' => 'Duroc',
                'specie_id' => 5,
                'createdby' => 1,
                'ownercompany' => 1
            ],*/
            [
                'name' => 'Homo Sapiens',
                'specie_id' => 6,
                'createdby' => 1,
                'ownercompany' => 1
            ]
        ]);    
    }
}
