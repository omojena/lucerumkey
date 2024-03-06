<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompoundSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('compounds')->insert([
            [
                'name' => 'compound1',
                'uid' => 'compounduid1',
                'createdby' => 1,
                'ownercompany' => 1,
                'effectonsleep_id' => 1,
                'compoundclass_id' => 1,
                'compoundsubclass_id' => 1,
                'target_id' => 1,
                'targetselectivity' => 'text',
                'abusepotential' => false
            ],[
                'name' => 'compound2',
                'uid' => 'compounduid2',
                'createdby' => 1,
                'ownercompany' => 1,
                'effectonsleep_id' => 1,
                'compoundclass_id' => 1,
                'compoundsubclass_id' => 1,
                'target_id' => 1,
                'targetselectivity' => 'text',
                'abusepotential' => false,

            ]
        ]);
    }
}
