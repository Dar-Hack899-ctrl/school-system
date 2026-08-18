<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Database\Seeder;

class AcademicYearSeeder extends Seeder
{
    public function run(): void
    {
        $year = AcademicYear::updateOrCreate(
            ['name' => '2025-2026'],
            ['start_date' => '2025-09-01', 'end_date' => '2026-06-30', 'is_current' => true]
        );

        Semester::updateOrCreate(
            ['academic_year_id' => $year->id, 'order' => 1],
            [
                'name' => 'الفصل الدراسي الأول',
                'start_date' => '2025-09-01',
                'end_date' => '2026-01-15',
                'is_current' => true,
            ]
        );

        Semester::updateOrCreate(
            ['academic_year_id' => $year->id, 'order' => 2],
            [
                'name' => 'الفصل الدراسي الثاني',
                'start_date' => '2026-01-25',
                'end_date' => '2026-06-30',
                'is_current' => false,
            ]
        );
    }
}
