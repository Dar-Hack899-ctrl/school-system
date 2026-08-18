<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use Illuminate\Http\Request;

class SemesterController extends Controller
{
    public function index(Request $request)
    {
        $query = Semester::with('academicYear');

        if ($academicYearId = $request->get('academic_year_id')) {
            $query->where('academic_year_id', $academicYearId);
        }

        return response()->json(['data' => $query->orderByDesc('start_date')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'name' => 'required|string|max:100',
            'order' => 'required|integer|min:1|max:4',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'is_current' => 'boolean',
        ]);

        if ($data['is_current'] ?? false) {
            Semester::where('academic_year_id', $data['academic_year_id'])->update(['is_current' => false]);
        }

        $semester = Semester::create($data);

        return response()->json(['message' => 'تم إضافة الفصل الدراسي بنجاح', 'data' => $semester], 201);
    }
}
