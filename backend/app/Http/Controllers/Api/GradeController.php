<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkStoreGradesRequest;
use App\Http\Requests\UpdateGradeRequest;
use App\Http\Resources\GradeResource;
use App\Models\Grade;
use App\Models\Section;
use App\Services\GradeCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GradeController extends Controller
{
    public function __construct(private GradeCalculationService $calculator)
    {
    }

    /**
     * إدخال/تعديل درجات فصل كامل في مادة ونوع تقييم معيّنين دفعة واحدة (كشف رصد درجات).
     * إعادة إرسال نفس الطلب لاحقاً يُحدِّث الدرجات الموجودة بدل تكرارها.
     */
    public function bulkStore(BulkStoreGradesRequest $request)
    {
        $data = $request->validated();
        $teacherId = $request->user()->teacher?->id;

        $saved = DB::transaction(function () use ($data, $teacherId) {
            $results = [];
            foreach ($data['scores'] as $entry) {
                $results[] = Grade::updateOrCreate(
                    [
                        'student_id' => $entry['student_id'],
                        'subject_id' => $data['subject_id'],
                        'semester_id' => $data['semester_id'],
                        'exam_type_id' => $data['exam_type_id'],
                    ],
                    [
                        'teacher_id' => $teacherId,
                        'score' => $entry['score'],
                        'max_score' => $data['max_score'],
                    ]
                );
            }
            return $results;
        });

        return response()->json([
            'message' => 'تم حفظ الدرجات بنجاح',
            'saved_count' => count($saved),
        ]);
    }

    /**
     * عرض كشف درجات فصل في مادة ونوع تقييم معيّنين (لتعبئة شاشة الإدخال مسبقاً).
     * يُرجع كل طلاب الفصل حتى من لا توجد له درجة بعد.
     */
    public function forSectionSubject(Request $request)
    {
        $request->validate([
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'semester_id' => 'required|exists:semesters,id',
            'exam_type_id' => 'required|exists:exam_types,id',
        ]);

        $section = Section::with('students.user')->findOrFail($request->section_id);

        $existing = Grade::where('subject_id', $request->subject_id)
            ->where('semester_id', $request->semester_id)
            ->where('exam_type_id', $request->exam_type_id)
            ->whereIn('student_id', $section->students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $data = $section->students->map(function ($student) use ($existing) {
            $grade = $existing->get($student->id);
            return [
                'student_id' => $student->id,
                'student_number' => $student->student_number,
                'student_name' => $student->user->name,
                'score' => $grade->score ?? null,
                'max_score' => $grade->max_score ?? null,
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function update(UpdateGradeRequest $request, Grade $grade)
    {
        $grade->update($request->validated());

        return (new GradeResource($grade->fresh(['subject', 'examType'])))
            ->additional(['message' => 'تم تحديث الدرجة بنجاح']);
    }

    public function destroy(Grade $grade)
    {
        $grade->delete();

        return response()->json(['message' => 'تم حذف الدرجة بنجاح']);
    }

    /** كشف درجات طالب كامل (كل المواد) لفصل دراسي - جاهز للطباعة من الواجهة */
    public function studentTranscript(Request $request, \App\Models\Student $student)
    {
        $request->validate(['semester_id' => 'required|exists:semesters,id']);
        $semesterId = (int) $request->semester_id;

        $grades = $student->grades()
            ->with(['subject', 'examType'])
            ->where('semester_id', $semesterId)
            ->get()
            ->groupBy('subject_id');

        $subjectsReport = $grades->map(function ($items) use ($student, $semesterId) {
            $subject = $items->first()->subject;
            return [
                'subject_id' => $subject->id,
                'subject_name' => $subject->name,
                'entries' => GradeResource::collection($items),
                'final_percentage' => $this->calculator->subjectFinalPercentage($student, $subject->id, $semesterId),
            ];
        })->values();

        return response()->json([
            'data' => [
                'student_id' => $student->id,
                'student_number' => $student->student_number,
                'student_name' => $student->user->name,
                'semester_id' => $semesterId,
                'subjects' => $subjectsReport,
                'overall_average' => $this->calculator->overallAverage($student, $semesterId),
            ],
        ]);
    }

    /** تقرير ترتيب طلاب فصل حسب المعدل العام لفصل دراسي */
    public function sectionRanking(Request $request, Section $section)
    {
        $request->validate(['semester_id' => 'required|exists:semesters,id']);

        return response()->json([
            'data' => $this->calculator->sectionRanking($section, (int) $request->semester_id),
        ]);
    }

    /** متوسط أداء فصل في مادة معينة - مفيد لمقارنة أداء الشعب/المعلمين */
    public function sectionSubjectAverage(Request $request, Section $section)
    {
        $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'semester_id' => 'required|exists:semesters,id',
        ]);

        return response()->json([
            'data' => [
                'section_id' => $section->id,
                'subject_id' => (int) $request->subject_id,
                'average_percentage' => $this->calculator->sectionSubjectAverage(
                    $section, (int) $request->subject_id, (int) $request->semester_id
                ),
            ],
        ]);
    }
}
