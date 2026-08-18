<?php

namespace Database\Seeders;

use App\Models\GradeLevel;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            ['name' => 'اللغة العربية', 'code' => 'ARB', 'color' => '#2563eb'],
            ['name' => 'اللغة الإنجليزية', 'code' => 'ENG', 'color' => '#7c3aed'],
            ['name' => 'الرياضيات', 'code' => 'MATH', 'color' => '#dc2626'],
            ['name' => 'العلوم', 'code' => 'SCI', 'color' => '#16a34a'],
            ['name' => 'الفيزياء', 'code' => 'PHY', 'color' => '#0891b2'],
            ['name' => 'الكيمياء', 'code' => 'CHEM', 'color' => '#ca8a04'],
            ['name' => 'الأحياء', 'code' => 'BIO', 'color' => '#059669'],
            ['name' => 'التربية الإسلامية', 'code' => 'ISL', 'color' => '#65a30d'],
            ['name' => 'الدراسات الاجتماعية', 'code' => 'SOC', 'color' => '#9333ea'],
            ['name' => 'الحاسوب', 'code' => 'CS', 'color' => '#334155'],
            ['name' => 'التربية الرياضية', 'code' => 'PE', 'color' => '#ea580c'],
            ['name' => 'التربية الفنية', 'code' => 'ART', 'color' => '#db2777'],
        ];

        foreach ($subjects as $s) {
            Subject::updateOrCreate(['code' => $s['code']], $s);
        }

        $this->assignSubjectsToGradeLevels();
    }

    /**
     * ربط كل صف بالمواد المناسبة له وعدد حصصها الأسبوعية.
     * (خطة دراسية مبسّطة وواقعية قابلة للتعديل لاحقاً من لوحة التحكم)
     */
    private function assignSubjectsToGradeLevels(): void
    {
        $core = [ // تُدرَّس في كل المراحل: عربي، إنجليزي، رياضيات، إسلامية، رياضة، فنية
            'ARB' => 6, 'ENG' => 5, 'MATH' => 6, 'ISL' => 2, 'PE' => 2, 'ART' => 1,
        ];

        foreach (GradeLevel::all() as $grade) {
            $plan = $core;

            if ($grade->stage === 'primary') {
                $plan['SCI'] = 3;
                $plan['SOC'] = 2;
            } elseif ($grade->stage === 'middle') {
                $plan['SCI'] = 4;
                $plan['SOC'] = 2;
                $plan['CS'] = 2;
            } else { // secondary
                $plan['PHY'] = 4;
                $plan['CHEM'] = 4;
                $plan['BIO'] = 3;
                $plan['SOC'] = 1;
                $plan['CS'] = 2;
            }

            foreach ($plan as $code => $weeklyPeriods) {
                $subject = Subject::where('code', $code)->first();
                if ($subject) {
                    $grade->subjects()->syncWithoutDetaching([
                        $subject->id => ['weekly_periods' => $weeklyPeriods],
                    ]);
                }
            }
        }
    }
}
