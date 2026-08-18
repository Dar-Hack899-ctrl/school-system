<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignStudentsToSectionRequest;
use App\Http\Requests\StoreSectionRequest;
use App\Http\Requests\UpdateSectionRequest;
use App\Http\Resources\SectionResource;
use App\Http\Resources\StudentResource;
use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    /** قائمة الفصول (الشعب) + فلترة حسب الصف/السنة الدراسية */
    public function index(Request $request)
    {
        $query = Section::with(['gradeLevel', 'homeroomTeacher.user'])->withCount('students');

        if ($gradeLevelId = $request->get('grade_level_id')) {
            $query->where('grade_level_id', $gradeLevelId);
        }

        $academicYearId = $request->get('academic_year_id') ?? AcademicYear::current()?->id;
        if ($academicYearId) {
            $query->where('academic_year_id', $academicYearId);
        }

        $sections = $query->join('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->orderBy('grade_levels.level_order')
            ->orderBy('sections.name')
            ->select('sections.*')
            ->get();

        return SectionResource::collection($sections);
    }

    public function store(StoreSectionRequest $request)
    {
        $section = Section::create($request->validated());

        return (new SectionResource($section->load(['gradeLevel', 'homeroomTeacher.user'])))
            ->additional(['message' => 'تم إنشاء الفصل بنجاح'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Section $section)
    {
        $section->load(['gradeLevel', 'homeroomTeacher.user'])->loadCount('students');

        return new SectionResource($section);
    }

    public function update(UpdateSectionRequest $request, Section $section)
    {
        $section->update($request->validated());

        return (new SectionResource($section->fresh(['gradeLevel', 'homeroomTeacher.user'])))
            ->additional(['message' => 'تم تحديث بيانات الفصل بنجاح']);
    }

    public function destroy(Section $section)
    {
        if ($section->students()->exists()) {
            return response()->json([
                'message' => 'لا يمكن حذف الفصل لوجود طلاب مسجّلين فيه. انقلهم إلى فصل آخر أولاً.',
            ], 422);
        }

        $section->delete();

        return response()->json(['message' => 'تم حذف الفصل بنجاح']);
    }

    /** قائمة طلاب الفصل */
    public function students(Section $section)
    {
        $students = $section->students()->with(['user'])->orderBy('student_number')->get();

        return StudentResource::collection($students);
    }

    /** توزيع/نقل مجموعة طلاب إلى هذا الفصل دفعة واحدة (مع مراعاة السعة القصوى) */
    public function assignStudents(AssignStudentsToSectionRequest $request, Section $section)
    {
        $studentIds = $request->validated('student_ids');

        $currentCount = $section->students()->count();
        $availableSeats = $section->capacity - $currentCount;

        if (count($studentIds) > $availableSeats) {
            return response()->json([
                'message' => "لا توجد سعة كافية في الفصل. المقاعد المتاحة: {$availableSeats}",
            ], 422);
        }

        Student::whereIn('id', $studentIds)->update(['section_id' => $section->id]);

        return response()->json([
            'message' => 'تم توزيع الطلاب على الفصل بنجاح',
            'assigned_count' => count($studentIds),
        ]);
    }
}
