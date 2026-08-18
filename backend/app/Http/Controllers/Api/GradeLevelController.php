<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGradeLevelRequest;
use App\Http\Requests\SyncGradeLevelSubjectsRequest;
use App\Http\Resources\GradeLevelResource;
use App\Models\GradeLevel;
use Illuminate\Http\Request;

class GradeLevelController extends Controller
{
    /** قائمة الصفوف الدراسية مرتبة من الأول الأساسي للثالث الثانوي */
    public function index(Request $request)
    {
        $query = GradeLevel::withCount('sections');

        if ($stage = $request->get('stage')) {
            $query->where('stage', $stage);
        }

        $grades = $query->orderBy('level_order')->get();

        return GradeLevelResource::collection($grades);
    }

    public function store(StoreGradeLevelRequest $request)
    {
        $grade = GradeLevel::create($request->validated());

        return (new GradeLevelResource($grade))
            ->additional(['message' => 'تم إضافة الصف الدراسي بنجاح'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(GradeLevel $gradeLevel)
    {
        $gradeLevel->load('subjects')->loadCount('sections');

        return new GradeLevelResource($gradeLevel);
    }

    public function update(StoreGradeLevelRequest $request, GradeLevel $gradeLevel)
    {
        $gradeLevel->update($request->validated());

        return (new GradeLevelResource($gradeLevel))
            ->additional(['message' => 'تم تحديث الصف الدراسي بنجاح']);
    }

    public function destroy(GradeLevel $gradeLevel)
    {
        if ($gradeLevel->sections()->exists()) {
            return response()->json([
                'message' => 'لا يمكن حذف الصف لوجود فصول (شعب) مرتبطة به',
            ], 422);
        }

        $gradeLevel->delete();

        return response()->json(['message' => 'تم حذف الصف الدراسي بنجاح']);
    }

    /**
     * ضبط خطة المواد لهذا الصف: أي المواد تُدرَّس فيه وكم حصة أسبوعياً لكل مادة.
     * تُستخدم مباشرة كمُدخل لمحرك الجدولة الذكي في المرحلة القادمة.
     */
    public function syncSubjects(SyncGradeLevelSubjectsRequest $request, GradeLevel $gradeLevel)
    {
        $syncData = [];
        foreach ($request->validated('subjects') as $item) {
            $syncData[$item['subject_id']] = ['weekly_periods' => $item['weekly_periods']];
        }

        $gradeLevel->subjects()->sync($syncData);

        return (new GradeLevelResource($gradeLevel->load('subjects')))
            ->additional(['message' => 'تم تحديث خطة المواد للصف بنجاح']);
    }
}
