<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkMarkAttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    /**
     * تسجيل حضور/غياب فصل كامل ليوم معيّن دفعة واحدة.
     * يُستخدم أيضاً لتعديل حضور مُسجَّل مسبقاً لنفس اليوم (updateOrCreate لكل طالب).
     */
    public function markBulk(BulkMarkAttendanceRequest $request)
    {
        $data = $request->validated();
        $recordedBy = $request->user()->id;

        $result = DB::transaction(function () use ($data, $recordedBy) {
            $saved = [];
            foreach ($data['records'] as $record) {
                $saved[] = Attendance::updateOrCreate(
                    [
                        'student_id' => $record['student_id'],
                        'date' => $data['date'],
                    ],
                    [
                        'section_id' => $data['section_id'],
                        'status' => $record['status'],
                        'notes' => $record['notes'] ?? null,
                        'recorded_by' => $recordedBy,
                    ]
                );
            }
            return $saved;
        });

        return response()->json([
            'message' => 'تم تسجيل الحضور بنجاح',
            'saved_count' => count($result),
        ]);
    }

    /**
     * عرض حضور فصل معيّن في تاريخ معيّن (لتعبئة الشاشة مسبقاً عند فتحها مرة أخرى).
     * يُرجع كل طلاب الفصل حتى من لم يُسجَّل له حضور بعد (status = null).
     */
    public function forSectionAndDate(Request $request)
    {
        $request->validate([
            'section_id' => 'required|exists:sections,id',
            'date' => 'required|date',
        ]);

        $section = Section::with('students.user')->findOrFail($request->section_id);
        $existing = Attendance::where('section_id', $section->id)
            ->where('date', $request->date)
            ->get()
            ->keyBy('student_id');

        $data = $section->students->map(function (Student $student) use ($existing) {
            $attendance = $existing->get($student->id);
            return [
                'student_id' => $student->id,
                'student_number' => $student->student_number,
                'student_name' => $student->user->name,
                'status' => $attendance->status ?? null,
                'notes' => $attendance->notes ?? null,
            ];
        });

        return response()->json(['data' => $data]);
    }

    /** سجل حضور طالب خلال فترة معيّنة */
    public function studentHistory(Request $request, Student $student)
    {
        $query = $student->attendances()->orderByDesc('date');

        if ($from = $request->get('from')) {
            $query->whereDate('date', '>=', $from);
        }
        if ($to = $request->get('to')) {
            $query->whereDate('date', '<=', $to);
        }

        $records = $query->get();

        return response()->json([
            'data' => AttendanceResource::collection($records),
            'summary' => [
                'total_days' => $records->count(),
                'present' => $records->whereIn('status', ['present', 'late'])->count(),
                'absent' => $records->where('status', 'absent')->count(),
                'excused' => $records->where('status', 'excused')->count(),
                'attendance_rate' => $student->attendanceRate($request->get('from'), $request->get('to')),
            ],
        ]);
    }

    /** تقرير حضور فصل كامل خلال فترة: نسبة كل طالب + الأكثر غياباً */
    public function sectionReport(Request $request, Section $section)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $students = $section->students()->with('user')->get();

        $report = $students->map(function (Student $student) use ($request) {
            return [
                'student_id' => $student->id,
                'student_number' => $student->student_number,
                'student_name' => $student->user->name,
                'attendance_rate' => $student->attendanceRate($request->get('from'), $request->get('to')),
            ];
        })->sortBy('attendance_rate')->values();

        return response()->json(['data' => $report]);
    }
}
