<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassSchedule;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /**
     * إحصائيات لوحة التحكم، بمحتوى مختلف تماماً حسب دور المستخدم الحالي
     * (الإدارة ترى أرقام المدرسة كاملة، المعلم يرى جدول يومه وعبئه، الطالب يرى
     * حضوره ودرجاته الأخيرة، ولي الأمر يرى ملخصاً سريعاً عن أبنائه).
     */
    public function stats(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'data' => match ($user->role) {
                User::ROLE_ADMIN, User::ROLE_STAFF => $this->adminStats(),
                User::ROLE_TEACHER => $this->teacherStats($user),
                User::ROLE_STUDENT => $this->studentStats($user),
                User::ROLE_PARENT => $this->parentStats($user),
                default => [],
            },
        ]);
    }

    private function adminStats(): array
    {
        $todayAttendance = Attendance::whereDate('date', Carbon::today())->get();
        $totalMarked = $todayAttendance->count();
        $presentCount = $todayAttendance->whereIn('status', ['present', 'late'])->count();

        return [
            'role' => 'admin',
            'students_count' => Student::count(),
            'teachers_count' => Teacher::count(),
            'sections_count' => Section::count(),
            'subjects_count' => Subject::count(),
            'today_attendance' => [
                'marked' => $totalMarked,
                'present' => $presentCount,
                'rate' => $totalMarked > 0 ? round(($presentCount / $totalMarked) * 100, 1) : null,
            ],
            'grades_entered_this_week' => Grade::where('created_at', '>=', now()->subDays(7))->count(),
        ];
    }

    private function teacherStats(User $user): array
    {
        $teacher = $user->teacher;
        if (! $teacher) {
            return ['role' => 'teacher', 'weekly_load' => 0, 'sections_taught' => 0, 'today_schedule' => []];
        }

        $todayCode = $this->todayDayCode();

        $todaySchedule = $todayCode
            ? ClassSchedule::with(['section.gradeLevel', 'subject', 'timeSlot'])
                ->where('teacher_id', $teacher->id)
                ->where('day_of_week', $todayCode)
                ->get()
                ->sortBy(fn ($e) => $e->timeSlot->period_number)
                ->values()
            : collect();

        return [
            'role' => 'teacher',
            'weekly_load' => $teacher->classSchedules()->count(),
            'sections_taught' => $teacher->classSchedules()->distinct('section_id')->count('section_id'),
            'today_schedule' => $todaySchedule->map(fn ($e) => [
                'subject' => $e->subject->name,
                'section' => $e->section->full_name,
                'period' => $e->timeSlot->period_number,
                'time' => substr($e->timeSlot->start_time, 0, 5) . ' - ' . substr($e->timeSlot->end_time, 0, 5),
            ]),
        ];
    }

    private function studentStats(User $user): array
    {
        $student = $user->student;
        if (! $student) {
            return ['role' => 'student', 'attendance_rate' => null, 'today_schedule' => [], 'recent_grades' => []];
        }

        $todayCode = $this->todayDayCode();

        $todaySchedule = ($todayCode && $student->section_id)
            ? ClassSchedule::with(['subject', 'teacher.user', 'timeSlot'])
                ->where('section_id', $student->section_id)
                ->where('day_of_week', $todayCode)
                ->get()
                ->sortBy(fn ($e) => $e->timeSlot->period_number)
                ->values()
            : collect();

        $recentGrades = $student->grades()->with(['subject', 'examType'])->latest()->limit(5)->get();

        return [
            'role' => 'student',
            'attendance_rate' => $student->attendanceRate(),
            'section_name' => $student->section?->full_name,
            'today_schedule' => $todaySchedule->map(fn ($e) => [
                'subject' => $e->subject->name,
                'teacher' => $e->teacher->user->name,
                'period' => $e->timeSlot->period_number,
                'time' => substr($e->timeSlot->start_time, 0, 5) . ' - ' . substr($e->timeSlot->end_time, 0, 5),
            ]),
            'recent_grades' => $recentGrades->map(fn ($g) => [
                'subject' => $g->subject->name,
                'exam_type' => $g->examType->name,
                'score' => (float) $g->score,
                'max_score' => (float) $g->max_score,
                'percentage' => $g->percentage,
            ]),
        ];
    }

    private function parentStats(User $user): array
    {
        $guardian = $user->guardianProfile;
        $children = $guardian
            ? $guardian->students()->with(['user', 'section.gradeLevel'])->get()
            : collect();

        return [
            'role' => 'parent',
            'children' => $children->map(fn (Student $s) => [
                'id' => $s->id,
                'name' => $s->user->name,
                'section' => $s->section?->full_name,
                'attendance_rate' => $s->attendanceRate(),
            ]),
        ];
    }

    /** يحوّل رقم اليوم في Carbon (0=الأحد..6=السبت) لترميز النظام (1=الأحد..5=الخميس)، أو null لعطلة نهاية الأسبوع */
    private function todayDayCode(): ?int
    {
        $carbonDay = Carbon::now()->dayOfWeek; // 0=Sunday..6=Saturday
        $code = $carbonDay + 1;
        return ($code >= 1 && $code <= 5) ? $code : null;
    }
}
