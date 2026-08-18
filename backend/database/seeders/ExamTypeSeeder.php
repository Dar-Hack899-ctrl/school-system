<?php

namespace Database\Seeders;

use App\Models\ExamType;
use Illuminate\Database\Seeder;

class ExamTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'المشاركة والواجبات', 'weight_percent' => 10],
            ['name' => 'اختبار قصير', 'weight_percent' => 10],
            ['name' => 'اختبار منتصف الفصل', 'weight_percent' => 30],
            ['name' => 'الاختبار النهائي', 'weight_percent' => 50],
        ];

        foreach ($types as $t) {
            ExamType::updateOrCreate(['name' => $t['name']], $t);
        }
    }
}
