<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentSeeder extends Seeder
{
    
     //Run the database seeds.
     
    public function run():void
    {
        $departments = [
            ['id' => 1, 'name' => 'Human Resources (HR)'],
            ['id' => 2, 'name' => 'Finance'],
            ['id' => 3, 'name' => 'Information Technology (IT)'],
            ['id' => 4, 'name' => 'Marketing'],
            ['id' => 5, 'name' => 'Operations'],
        ];

        foreach ($departments as $dept){
            \App\Models\Department::updateOrCreate(
                ['id' => $dept['id']],
                ['name' => $dept['name']]);
            }
    }
            
}