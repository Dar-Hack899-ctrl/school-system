<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Http\Resources\SubjectResource;
use App\Models\Subject;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    /** قائمة المواد + بحث بالاسم أو الرمز */
    public function index(Request $request)
    {
        $query = Subject::withCount('teachers');

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $subjects = $query->orderBy('name')->paginate($request->get('per_page', 20));

        return SubjectResource::collection($subjects);
    }

    public function store(StoreSubjectRequest $request)
    {
        $subject = Subject::create($request->validated());

        return (new SubjectResource($subject))
            ->additional(['message' => 'تم إضافة المادة بنجاح'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Subject $subject)
    {
        $subject->load('gradeLevels')->loadCount('teachers');

        return new SubjectResource($subject);
    }

    public function update(UpdateSubjectRequest $request, Subject $subject)
    {
        $subject->update($request->validated());

        return (new SubjectResource($subject))
            ->additional(['message' => 'تم تحديث المادة بنجاح']);
    }

    public function destroy(Subject $subject)
    {
        if ($subject->teachers()->exists() || $subject->gradeLevels()->exists()) {
            return response()->json([
                'message' => 'لا يمكن حذف المادة لارتباطها بمعلمين أو صفوف دراسية. يمكنك تعطيلها بدلاً من ذلك.',
            ], 422);
        }

        $subject->delete();

        return response()->json(['message' => 'تم حذف المادة بنجاح']);
    }
}
