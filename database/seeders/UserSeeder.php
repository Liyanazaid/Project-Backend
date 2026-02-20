<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. ADMIN (1 User)
        User::create([
            'name' => 'System Admin',
            'email' => 'admin@gmail.com',
            'password' => $password,
            'role' => 'admin',
            'department_id' => null,
        ]);

        // 2. MANAGERS (4 Users - One per dept, except Operations)
        $managers = [
            ['name' => 'HR Manager', 'email' => 'hr.manager@gmail.com', 'dept' => 1],
            ['name' => 'Finance Manager', 'email' => 'finance.manager@gmail.com', 'dept' => 2],
            ['name' => 'IT Manager', 'email' => 'it.manager@gmail.com', 'dept' => 3],
            ['name' => 'Marketing Manager', 'email' => 'marketing.manager@gmail.com', 'dept' => 4],
        ];

        foreach ($managers as $m) {
            User::create([
                'name' => $m['name'],
                'email' => $m['email'],
                'password' => $password,
                'role' => 'manager',
                'department_id' => $m['dept'],
            ]);
        }

        // 3. EMPLOYEES (7 Users - Distributed)
        $employees = [
            ['name' => 'HR Staff', 'email' => 'hr.staff@gmail.com', 'dept' => 1],
            ['name' => 'Finance Staff', 'email' => 'finance.staff@gmail.com', 'dept' => 2],
            ['name' => 'IT Specialist', 'email' => 'it.staff@gmail.com', 'dept' => 3],
            ['name' => 'Marketing Lead', 'email' => 'marketing.staff@gmail.com', 'dept' => 4],
            ['name' => 'Ops Coordinator', 'email' => 'ops.staff@gmail.com', 'dept' => 5],
            ['name' => 'Junior Developer', 'email' => 'dev.staff@gmail.com', 'dept' => 3], // Extra IT
            ['name' => 'Ops Junior', 'email' => 'ops.jr@gmail.com', 'dept' => 5], // Extra Ops
        ];

        foreach ($employees as $e) {
            User::create([
                'name' => $e['name'],
                'email' => $e['email'],
                'password' => $password,
                'role' => 'employee',
                'department_id' => $e['dept'],
            ]);
        }

        // 4. CUSTOMER (Optional / Extra)
        User::create([
            'name' => 'Property Customer',
            'email' => 'customer@gmail.com',
            'password' => Hash::make('customer'),
            'role' => 'employee', 
            'department_id' => null,
        ]);
    }
}