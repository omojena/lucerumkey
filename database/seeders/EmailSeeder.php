<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EmailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('emails')->insert([
            [
                'user_id' => 1,
                'email' => 'jmv2198@gmail.com'
            ],
            [
                'user_id' => 6,
                'email' => 'monica.metea@pceconsult.com'
            ],
            [
                'user_id' => 7,
                'email' => 'monica.metea@pceconsult.com'
            ]             
        ]);
    }
}
