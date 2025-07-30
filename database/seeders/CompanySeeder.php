<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('companies')->insert([
            [
                'companyname' => "Lucerum-Test",
                'uid' => "Lucerum-Test",
                'countryoforigin' => "EEUU",
                'registeringcode' => "201",
                'createdby' => 1,
                'lastupdatedby' => 1
            ],[
                'companyname' => "Preclinical Electrophysiology Consulting",
                'uid' => "Preclinical Electrophysiology Consulting",
                'countryoforigin' => "france",
                'registeringcode' => "202",
                'createdby' => 1,
                'lastupdatedby' => 1
            ]
    ]);
    }
}
