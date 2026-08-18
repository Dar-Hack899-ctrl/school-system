<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    private array $maleFirstNames = ['محمد', 'أحمد', 'علي', 'عمر', 'خالد', 'يوسف', 'حسن', 'كريم', 'زياد', 'ماجد'];
    private array $femaleFirstNames = ['فاطمة', 'مريم', 'سارة', 'نور', 'ليان', 'رهف', 'جنى', 'لين', 'ياسمين', 'دانة'];
    private array $lastNames = ['العلي', 'الأحمد', 'الحسن', 'المصري', 'الخطيب', 'زيدان', 'النجار', 'حمدان', 'العبدالله', 'شاهين'];

    public function run(): void
    {
        $year = AcademicYear::where('is_current', true)->first();
        if (! $year) {
            $this->command->warn('لا توجد سنة دراسية حالية، تخطي DemoDataSeeder');
            return;
        }

        // 1) إنشاء معلم مختص لكل مادة (3 معلمين لكل مادة لتغطية كل الصفوف بدون تعارض)
        $teachersBySubject = $this->createTeachers();

        // 2) إنشاء فصلين (أ، ب) لكل صف من الأول الأساسي حتى الثالث الثانوي + توزيع الطلاب
        foreach (GradeLevel::orderBy('level_order')->get() as $grade) {
            foreach (['أ', 'ب'] as $sectionName) {
                $section = Section::updateOrCreate(
                    [
                        'grade_level_id' => $grade->id,
                        'academic_year_id' => $year->id,
                        'name' => $sectionName,
                    ],
                    ['capacity' => 30]
                );

                $this->createStudentsForSection($section, $grade);
            }
        }

        $this->command?->info('تم إنشاء بيانات تجريبية: ' . Teacher::count() . ' معلم، ' . Section::count() . ' فصل، ' . Student::count() . ' طالب');
    }

    private function createTeachers(): void
    {
        $counter = 2; // T-0001 مستخدم مسبقاً للمعلم التجريبي في UserSeeder

        foreach (Subject::all() as $subject) {
            for ($i = 1; $i <= 3; $i++) {
                $counter++;
                $name = $this->randomName();
                $employeeNumber = 'T-' . str_pad((string) $counter, 4, '0', STR_PAD_LEFT);

                $user = User::updateOrCreate(
                    ['email' => 'teacher' . $counter . '@school.test'],
                    [
                        'name' => $name . ' - معلم ' . $subject->name,
                        'password' => Hash::make('password'),
                        'role' => User::ROLE_TEACHER,
                        'is_active' => true,
                    ]
                );

                $teacher = Teacher::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'employee_number' => $employeeNumber,
                        'specialization' => $subject->name,
                        'hire_date' => now()->subYears(rand(1, 10)),
                        'max_weekly_periods' => 24,
                    ]
                );

                $teacher->subjects()->syncWithoutDetaching([$subject->id]);
            }
        }
    }

    private function createStudentsForSection(Section $section, GradeLevel $grade): void
    {
        $existingCount = Student::where('section_id', $section->id)->count();
        if ($existingCount >= 25) {
            return; // تم إنشاؤهم مسبقاً
        }

        for ($i = 1; $i <= 25; $i++) {
            $gender = $i % 2 === 0 ? 'female' : 'male';
            $name = $this->randomName($gender);
            $studentNumber = 'S-' . $grade->level_order . '-' . $section->name . '-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT) . '-' . Str::random(3);

            $email = 'student.' . Str::slug($studentNumber) . '@school.test';

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role' => User::ROLE_STUDENT,
                    'is_active' => true,
                ]
            );

            $student = Student::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'student_number' => $studentNumber,
                    'section_id' => $section->id,
                    'gender' => $gender,
                    'birth_date' => now()->subYears(6 + $grade->level_order)->subDays(rand(1, 300)),
                    'enrollment_date' => now()->subYears(rand(0, 3)),
                    'status' => 'active',
                ]
            );

            // إنشاء ولي أمر لكل طالب
            $guardianName = $this->randomName('male') . ' (ولي أمر)';
            $guardian = Guardian::create([
                'name' => $guardianName,
                'phone' => '05' . rand(10000000, 99999999),
                'job' => null,
            ]);

            $student->guardians()->attach($guardian->id, ['relation' => 'الأب', 'is_primary' => true]);
        }
    }

    private function randomName(?string $gender = null): string
    {
        $gender = $gender ?? (rand(0, 1) ? 'male' : 'female');
        $first = $gender === 'male'
            ? $this->maleFirstNames[array_rand($this->maleFirstNames)]
            : $this->femaleFirstNames[array_rand($this->femaleFirstNames)];

        return $first . ' ' . $this->lastNames[array_rand($this->lastNames)];
    }
}
