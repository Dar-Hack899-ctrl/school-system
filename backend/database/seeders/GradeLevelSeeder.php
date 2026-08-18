<?php

namespace Database\Seeders;

use App\Models\GradeLevel;
use Illuminate\Database\Seeder;

class GradeLevelSeeder extends Seeder
{
    public function run(): void
    {
        $grades = [
            ['name' => 'الصف الأول الأساسي', 'level_order' => 1, 'stage' => 'primary'],
            ['name' => 'الصف الثاني الأساسي', 'level_order' => 2, 'stage' => 'primary'],
            ['name' => 'الصف الثالث الأساسي', 'level_order' => 3, 'stage' => 'primary'],
            ['name' => 'الصف الرابع الأساسي', 'level_order' => 4, 'stage' => 'primary'],
            ['name' => 'الصف الخامس الأساسي', 'level_order' => 5, 'stage' => 'primary'],
            ['name' => 'الصف السادس الأساسي', 'level_order' => 6, 'stage' => 'primary'],
            ['name' => 'الصف السابع الأساسي', 'level_order' => 7, 'stage' => 'middle'],
            ['name' => 'الصف الثامن الأساسي', 'level_order' => 8, 'stage' => 'middle'],
            ['name' => 'الصف التاسع الأساسي', 'level_order' => 9, 'stage' => 'middle'],
            ['name' => 'الصف الأول الثانوي', 'level_order' => 10, 'stage' => 'secondary'],
            ['name' => 'الصف الثاني الثانوي', 'level_order' => 11, 'stage' => 'secondary'],
            ['name' => 'الصف الثالث الثانوي', 'level_order' => 12, 'stage' => 'secondary'],
        ];

        foreach ($grades as $grade) {
            GradeLevel::updateOrCreate(['level_order' => $grade['level_order']], $grade);
        }
    }
}
