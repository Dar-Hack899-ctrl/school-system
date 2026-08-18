<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExamTypeRequest;
use App\Models\ExamType;

class ExamTypeController extends Controller
{
    public function index()
    {
        return response()->json(['data' => ExamType::orderBy('id')->get()]);
    }

    public function store(StoreExamTypeRequest $request)
    {
        $examType = ExamType::create($request->validated());

        return response()->json([
            'message' => 'تم إضافة نوع التقييم بنجاح',
            'data' => $examType,
        ], 201);
    }

    public function update(StoreExamTypeRequest $request, ExamType $examType)
    {
        $examType->update($request->validated());

        return response()->json([
            'message' => 'تم تحديث نوع التقييم بنجاح',
            'data' => $examType,
        ]);
    }

    public function destroy(ExamType $examType)
    {
        if ($examType->grades()->exists()) {
            return response()->json([
                'message' => 'لا يمكن حذف نوع التقييم لوجود درجات مسجّلة عليه',
            ], 422);
        }

        $examType->delete();

        return response()->json(['message' => 'تم حذف نوع التقييم بنجاح']);
    }
}
