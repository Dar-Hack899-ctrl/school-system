<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    /** قائمة الطلاب + بحث بالاسم/رقم الطالب + فلترة حسب الفصل/الصف/الحالة */
    public function index(Request $request)
    {
        $query = Student::with(['user', 'section.gradeLevel']);

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('student_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($sectionId = $request->get('section_id')) {
            $query->where('section_id', $sectionId);
        }

        if ($gradeLevelId = $request->get('grade_level_id')) {
            $query->whereHas('section', fn ($q) => $q->where('grade_level_id', $gradeLevelId));
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $students = $query->orderBy('student_number')->paginate($request->get('per_page', 20));

        return StudentResource::collection($students);
    }

    /** إنشاء حساب مستخدم + سجل طالب (+ ولي أمر اختياري) في عملية واحدة */
    public function store(StoreStudentRequest $request)
    {
        $data = $request->validated();

        $student = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password'] ?? Str::random(10)),
                'role' => User::ROLE_STUDENT,
                'is_active' => true,
            ]);

            $student = Student::create([
                'user_id' => $user->id,
                'student_number' => $data['student_number'],
                'section_id' => $data['section_id'] ?? null,
                'gender' => $data['gender'],
                'birth_date' => $data['birth_date'] ?? null,
                'national_id' => $data['national_id'] ?? null,
                'address' => $data['address'] ?? null,
                'enrollment_date' => $data['enrollment_date'] ?? now(),
                'status' => $data['status'] ?? 'active',
            ]);

            if (! empty($data['guardian'])) {
                $guardian = Guardian::create([
                    'name' => $data['guardian']['name'],
                    'phone' => $data['guardian']['phone'],
                    'job' => $data['guardian']['job'] ?? null,
                ]);

                $student->guardians()->attach($guardian->id, [
                    'relation' => $data['guardian']['relation'] ?? 'ولي الأمر',
                    'is_primary' => true,
                ]);
            }

            return $student;
        });

        return (new StudentResource($student->load(['user', 'section.gradeLevel', 'guardians'])))
            ->additional(['message' => 'تم إضافة الطالب بنجاح'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Student $student)
    {
        $student->load(['user', 'section.gradeLevel', 'guardians']);

        return (new StudentResource($student))->additional([]);
    }

    public function update(UpdateStudentRequest $request, Student $student)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $student) {
            $student->user->update(array_filter([
                'name' => $data['name'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'] ?? null,
            ], fn ($v) => $v !== null));

            $student->update(collect($data)->only([
                'student_number', 'section_id', 'gender', 'birth_date',
                'national_id', 'address', 'enrollment_date', 'status',
            ])->toArray());
        });

        return (new StudentResource($student->fresh(['user', 'section.gradeLevel'])))
            ->additional(['message' => 'تم تحديث بيانات الطالب بنجاح']);
    }

    public function destroy(Student $student)
    {
        DB::transaction(function () use ($student) {
            $student->delete(); // soft delete
            $student->user->update(['is_active' => false]);
        });

        return response()->json(['message' => 'تم حذف الطالب بنجاح']);
    }

    /**
     * السجل الأكاديمي الكامل للطالب: الدرجات مجمّعة حسب المادة والفصل الدراسي + نسبة الحضور.
     */
    public function academicRecord(Request $request, Student $student)
    {
        $student->load(['section.gradeLevel']);

        $gradesQuery = $student->grades()->with(['subject', 'examType', 'semester']);
        if ($semesterId = $request->get('semester_id')) {
            $gradesQuery->where('semester_id', $semesterId);
        }

        $gradesBySubject = $gradesQuery->get()->groupBy(fn ($g) => $g->subject->name)
            ->map(function ($grades) {
                $totalWeighted = $grades->sum(fn ($g) => ($g->score / max($g->max_score, 1)) * $g->examType->weight_percent);
                return [
                    'entries' => $grades->map(fn ($g) => [
                        'exam_type' => $g->examType->name,
                        'score' => (float) $g->score,
                        'max_score' => (float) $g->max_score,
                        'percentage' => $g->percentage,
                        'semester' => $g->semester->name,
                    ]),
                    'final_percentage' => round($totalWeighted, 2),
                ];
            });

        return response()->json([
            'data' => [
                'student' => new StudentResource($student),
                'attendance_rate' => $student->attendanceRate(
                    $request->get('from'),
                    $request->get('to')
                ),
                'grades' => $gradesBySubject,
            ],
        ]);
    }
}
