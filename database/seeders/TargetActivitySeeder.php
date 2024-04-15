<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TargetActivitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('target_activities')->insert([
            [
                'target_activity' => 'uno'
            ],[
                'target_activity' => 'dos'
            ],[
                'target_activity' => 'tres'
            ]
        ]);
    }
}
