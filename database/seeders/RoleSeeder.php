<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('roles')->insert([
            ['name' => 'User',
             'guard_name'=> 'User'],
            ['name' => 'CompanyAdmin',
        'guard_name'=> 'CompanyAdmin'],
            ['name' => 'SysUser',
        'guard_name'=> 'SysUser'],
            ['name' => 'SysAdmin',
        'guard_name'=> 'SysAdmin'],
        ]);
    }
}
