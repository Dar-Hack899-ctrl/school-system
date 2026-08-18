<?php

namespace Database\Seeders;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // مدير النظام
        User::updateOrCreate(
            ['email' => 'admin@school.test'],
            [
                'name' => 'مدير النظام',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]
        );

        // موظف إدارة
        User::updateOrCreate(
            ['email' => 'staff@school.test'],
            [
                'name' => 'موظف الإدارة',
                'password' => Hash::make('password'),
                'role' => User::ROLE_STAFF,
                'is_active' => true,
            ]
        );

        // معلم تجريبي
        $teacherUser = User::updateOrCreate(
            ['email' => 'teacher@school.test'],
            [
                'name' => 'أحمد محمود - معلم',
                'password' => Hash::make('password'),
                'role' => User::ROLE_TEACHER,
                'is_active' => true,
            ]
        );

        Teacher::updateOrCreate(
            ['user_id' => $teacherUser->id],
            [
                'employee_number' => 'T-0001',
                'specialization' => 'الرياضيات',
                'hire_date' => '2020-09-01',
                'max_weekly_periods' => 24,
            ]
        );
    }
}
