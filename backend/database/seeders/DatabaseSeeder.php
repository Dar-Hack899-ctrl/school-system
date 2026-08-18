<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * ترتيب التنفيذ مهم بسبب العلاقات (Foreign Keys)
     */
    public function run(): void
    {
        $this->call([
            AcademicYearSeeder::class,
            GradeLevelSeeder::class,
            SubjectSeeder::class,      // يربط المواد بالصفوف أيضاً
            TimeSlotSeeder::class,
            ExamTypeSeeder::class,
            UserSeeder::class,
            DemoDataSeeder::class,     // فصول وطلاب ومعلمون تجريبيون إضافيون (اختياري للتجربة)
        ]);
    }
}
