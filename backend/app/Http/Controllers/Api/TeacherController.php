<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Http\Resources\TeacherResource;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TeacherController extends Controller
{
    /** قائمة المعلمين + بحث بالاسم/الرقم الوظيفي/التخصص + فلترة حسب المادة */
    public function index(Request $request)
    {
        $query = Teacher::with(['user', 'subjects'])->withCount('classSchedules');

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('employee_number', 'like', "%{$search}%")
                  ->orWhere('specialization', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($subjectId = $request->get('subject_id')) {
            $query->whereHas('subjects', fn ($q) => $q->where('subjects.id', $subjectId));
        }

        $teachers = $query->orderBy('id', 'desc')->paginate($request->get('per_page', 20));

        return TeacherResource::collection($teachers);
    }

    /** إنشاء حساب مستخدم + سجل معلم في عملية واحدة (Transaction) */
    public function store(StoreTeacherRequest $request)
    {
        $data = $request->validated();

        $teacher = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password'] ?? Str::random(10)),
                'role' => User::ROLE_TEACHER,
                'is_active' => true,
            ]);

            $teacher = Teacher::create([
                'user_id' => $user->id,
                'employee_number' => $data['employee_number'],
                'specialization' => $data['specialization'] ?? null,
                'hire_date' => $data['hire_date'] ?? null,
                'max_weekly_periods' => $data['max_weekly_periods'] ?? 24,
            ]);

            if (! empty($data['subject_ids'])) {
                $teacher->subjects()->sync($data['subject_ids']);
            }

            return $teacher;
        });

        return (new TeacherResource($teacher->load(['user', 'subjects'])))
            ->additional(['message' => 'تم إضافة المعلم بنجاح'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Teacher $teacher)
    {
        $teacher->load(['user', 'subjects', 'homeroomSections.gradeLevel', 'classSchedules']);

        return new TeacherResource($teacher);
    }

    public function update(UpdateTeacherRequest $request, Teacher $teacher)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $teacher) {
            $teacher->user->update(array_filter([
                'name' => $data['name'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'] ?? null,
            ], fn ($v) => $v !== null));

            $teacher->update(collect($data)->only([
                'employee_number', 'specialization', 'hire_date', 'max_weekly_periods',
            ])->toArray());

            if (isset($data['subject_ids'])) {
                $teacher->subjects()->sync($data['subject_ids']);
            }
        });

        return (new TeacherResource($teacher->fresh(['user', 'subjects'])))
            ->additional(['message' => 'تم تحديث بيانات المعلم بنجاح']);
    }

    public function destroy(Teacher $teacher)
    {
        if ($teacher->classSchedules()->exists()) {
            return response()->json([
                'message' => 'لا يمكن حذف المعلم لوجود حصص مجدولة له. احذف حصصه من الجدول أولاً أو عطّل حسابه.',
            ], 422);
        }

        DB::transaction(function () use ($teacher) {
            $teacher->delete(); // soft delete
            $teacher->user->update(['is_active' => false]);
        });

        return response()->json(['message' => 'تم حذف المعلم بنجاح']);
    }

    /** جدول حصص هذا المعلم الأسبوعي (سيُستخدم بشكل كامل في مرحلة الجدولة) */
    public function schedule(Teacher $teacher)
    {
        $schedule = $teacher->classSchedules()
            ->with(['section.gradeLevel', 'subject', 'timeSlot'])
            ->get()
            ->groupBy('day_of_week');

        return response()->json(['data' => $schedule]);
    }
}
