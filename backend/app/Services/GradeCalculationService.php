<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;

class GradeCalculationService
{
    /**
     * النسبة المئوية النهائية لطالب في مادة معينة خلال فصل دراسي،
     * محسوبة كمجموع (نسبة كل تقييم × وزنه) — مثال: مشاركة 10% + شهري 10% + نصفي 30% + نهائي 50%.
     */
    public function subjectFinalPercentage(Student $student, int $subjectId, int $semesterId): ?float
    {
        $grades = Grade::with('examType')
            ->where('student_id', $student->id)
            ->where('subject_id', $subjectId)
            ->where('semester_id', $semesterId)
            ->get();

        if ($grades->isEmpty()) {
            return null;
        }

        $weighted = $grades->sum(function (Grade $grade) {
            $percentage = $grade->max_score > 0 ? ($grade->score / $grade->max_score) : 0;
            return $percentage * $grade->examType->weight_percent;
        });

        return round($weighted, 2);
    }

    /**
     * المعدل العام لطالب عبر كل المواد التي له درجات فيها خلال فصل دراسي.
     */
    public function overallAverage(Student $student, int $semesterId): ?float
    {
        $subjectIds = Grade::where('student_id', $student->id)
            ->where('semester_id', $semesterId)
            ->distinct()
            ->pluck('subject_id');

        if ($subjectIds->isEmpty()) {
            return null;
        }

        $percentages = $subjectIds->map(fn ($subjectId) => $this->subjectFinalPercentage($student, $subjectId, $semesterId))
            ->filter(fn ($p) => $p !== null);

        if ($percentages->isEmpty()) {
            return null;
        }

        return round($percentages->avg(), 2);
    }

    /**
     * تقرير كامل لفصل دراسي (شعبة): معدل كل طالب مرتباً تنازلياً (الترتيب/Ranking).
     */
    public function sectionRanking(Section $section, int $semesterId): array
    {
        $students = $section->students()->with('user')->get();

        $results = $students->map(function (Student $student) use ($semesterId) {
            $average = $this->overallAverage($student, $semesterId);
            return [
                'student_id' => $student->id,
                'student_number' => $student->student_number,
                'student_name' => $student->user->name,
                'overall_average' => $average,
            ];
        })
        ->filter(fn ($row) => $row['overall_average'] !== null)
        ->sortByDesc('overall_average')
        ->values();

        return $results->map(function ($row, $index) {
            $row['rank'] = $index + 1;
            return $row;
        })->toArray();
    }

    /** متوسط درجات الفصل (الشعبة) في مادة معينة - لمقارنة أداء المعلمين/الفصول */
    public function sectionSubjectAverage(Section $section, int $subjectId, int $semesterId): ?float
    {
        $students = $section->students;
        if ($students->isEmpty()) {
            return null;
        }

        $percentages = $students->map(fn (Student $s) => $this->subjectFinalPercentage($s, $subjectId, $semesterId))
            ->filter(fn ($p) => $p !== null);

        return $percentages->isEmpty() ? null : round($percentages->avg(), 2);
    }
}
