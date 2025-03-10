<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SpecieSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('species')->insert([
            [
                'name' => 'Mouse',
                'createdby' => 1,
                'ownercompany' => 1,
                'description' => '/tmp/',
            ],[
                'name' => 'Rat',
                'createdby' => 1,
                'ownercompany' => 1,
                'description' => '/tmp/',
            ],[
                'name' => 'Dog',
                'createdby' => 1,
                'ownercompany' => 1,
                'description' => '/tmp/',
            ],[
                'name' => 'Monkey',
                'createdby' => 1,
                'ownercompany' => 1,
                'description' => '/tmp/',
            ],[
                'name' => 'Pig',
                'createdby' => 1,
                'ownercompany' => 1,
                'description' => '/tmp/',
            ],[
                'name' => 'Homo Sapiens',
                'createdby' => 1,
                'ownercompany' => 1,
                'description' => '/tmp/',
            ]            
        ]);
    }
}
