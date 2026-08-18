<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TimeSlot;
use Illuminate\Http\Request;

class TimeSlotController extends Controller
{
    /** كل الحصص الزمنية لليوم الدراسي (تشمل الفسحة) مرتبة - يبني عليها Angular شبكة الجدول */
    public function index()
    {
        return response()->json(['data' => TimeSlot::orderBy('period_number')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'period_number' => 'required|integer|min:1|unique:time_slots,period_number',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_break' => 'boolean',
            'label' => 'nullable|string|max:100',
        ]);

        $slot = TimeSlot::create($data);

        return response()->json(['message' => 'تمت إضافة الحصة الزمنية بنجاح', 'data' => $slot], 201);
    }

    public function update(Request $request, TimeSlot $timeSlot)
    {
        $data = $request->validate([
            'start_time' => 'sometimes|required|date_format:H:i',
            'end_time' => 'sometimes|required|date_format:H:i',
            'is_break' => 'boolean',
            'label' => 'nullable|string|max:100',
        ]);

        $timeSlot->update($data);

        return response()->json(['message' => 'تم تحديث الحصة الزمنية بنجاح', 'data' => $timeSlot]);
    }

    public function destroy(TimeSlot $timeSlot)
    {
        if ($timeSlot->classSchedules()->exists()) {
            return response()->json(['message' => 'لا يمكن حذف حصة زمنية مستخدَمة في الجدول الحالي'], 422);
        }

        $timeSlot->delete();

        return response()->json(['message' => 'تم حذف الحصة الزمنية بنجاح']);
    }
}
