<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as ModelsPermission;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user_list  = ModelsPermission::create(['name' => 'users.list']);
        $user_get   = ModelsPermission::create(['name' => 'users.get']);
        $user_create = ModelsPermission::create(['name' => 'users.create']);
        $user_update = ModelsPermission::create(['name' => 'users.update']);
        $user_delete = ModelsPermission::create(['name' => 'users.delete']);

        $user_role = Role::create(['name' => 'User']);
        $company_role = Role::create(['name' => 'CompanyAdmin']);
        $sys_user_role = Role::create(['name' => 'SysUser']);
        $sys_admin_role = Role::create(['name' => 'SysAdmin']);

        $sys_admin_role->givePermissionTo([
            $user_get, 
            $user_create,
            $user_update,
            $user_delete,
            $user_list
        ]);
        $company_role->givePermissionTo([
            $user_get, 
            $user_create,
            $user_update,
            $user_delete,
            $user_list
        ]);
        $user_role->givePermissionTo([
            $user_get, 
            $user_create,
            $user_update,
            $user_list
        ]);
        
        $sys_admin_role = User::create([
            'name'      => 'John',
            'username'  => 'SysAdmin',
            'firstname' => 'Smiths',
            'lastname'  => 'Smith',
            'uid'       =>  'jas',
            'company_id'  => 1,
            'verified'  => true,
            'role'  => 4,
            'password'  => bcrypt('Key2025*'),                
        ]);
        
        
        $user_role = User::create([
            'name'      => 'Admin2',
            'username'  => 'CompanyAdmin',
            'firstname' => 'Admin2',
            'lastname'  => 'Admin2',
            'uid'       =>  'admin',
            'company_id'  => 2,
            'verified'  => true,
            'role'      => 1,
            'password'  => bcrypt(12345678),                
        ]);

        $company_role = User::insert([
            [
                'name'      => 'Admin2',
                'username'  => 'CompanyAdmin2',
                'firstname' => 'Admin2',
                'lastname'  => 'Admin2',
                'uid'       =>  'admin',
                'company_id'  => 1,
                'verified'  => true,
                'role'      => 2,
                'password'  => bcrypt(12345678),                
            ],[
                'name'          => 'Monica',
                'username'      => 'MonicaLuc',
                'firstname'     => 'Metea',
                'lastname'      => 'Metea',
                'uid'           =>  'SysAdmin',
                'company_id'    => 1,
                'verified'      => true,
                'role'          => 2,
                'password'  => bcrypt(12345678),  
            ],
            [
            'name'          => 'Monica',
            'username'      => 'MonicaPCEC',
            'firstname'     => 'Metea',
            'lastname'      => 'Metea',
            'uid'           =>  'SysAdmin',
            'company_id'    => 2,
            'verified'      => true,
            'role'          => 2,
            'password'  => bcrypt(12345678),                
            ],[
            'name'          => 'Monica',
            'username'      => 'MonicaPCECTest',
            'firstname'     => 'Metea',
            'lastname'      => 'Metea',
            'uid'           =>  'SysAdmin',
            'company_id'    => 2,
            'verified'      => true,
            'role'          => 2,
            'password'  => bcrypt(12345678),                
            ],[
            'name'          => 'JazzPharma',
            'username'      => 'JazzPharmaAdmin',
            'firstname'     => 'JazzPharma',
            'lastname'      => 'JazzPharma',
            'uid'           =>  'CompanyAdmin',
            'company_id'    => 2,
            'verified'      => true,
            'role'          => 2,
            'password'      => bcrypt('A7k#r9!Z'),
            ]
        ]);
        

        $quality = User::create([
            'name'      => 'Andres',
            'username'  => 'Quality',
            'firstname' => 'Smiths',
            'lastname'  => 'Smith',
            'uid'       =>  'jas',
            'company_id'  => 1,
            'verified'  => true,
            'role'      => 5,
            'password'  => bcrypt(12345678),                
        ]);
        
        $DeletedUser = User::create([
            'name'      => 'DeletedUser',
            'username'  => 'DeletedUser',
            'firstname' => 'DeletedUser',
            'lastname'  => 'DeletedUser',
            'uid'       =>  'DeletedUser',
            'company_id'  => 1,
            'verified'  => true,
            'role'      => 4,
            'password'  => bcrypt(12345678),                
        ]);
        
    }
}
