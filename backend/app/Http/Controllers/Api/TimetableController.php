<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateTimetableRequest;
use App\Http\Requests\StoreClassScheduleRequest;
use App\Http\Requests\UpdateClassScheduleRequest;
use App\Http\Resources\ClassScheduleResource;
use App\Models\AcademicYear;
use App\Models\ClassSchedule;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\TimeSlot;
use App\Services\TimetableGeneratorService;
use Illuminate\Http\Request;

class TimetableController extends Controller
{
    public function __construct(private TimetableGeneratorService $generator)
    {
    }

    /**
     * توليد الجدول الأسبوعي تلقائياً لكل الصفوف (أو صفوف محددة).
     * regenerate=true (الافتراضي) يمسح كل الحصص غير المُثبَّتة يدوياً ويعيد توزيعها من جديد،
     * بينما الحصص المُثبَّتة (is_locked=true) تبقى كما هي دائماً.
     */
    public function generate(GenerateTimetableRequest $request)
    {
        $result = $this->generator->generate(
            academicYearId: $request->validated('academic_year_id'),
            regenerate: $request->boolean('regenerate', true),
            sectionIds: $request->validated('section_ids'),
        );

        $success = empty($result['unplaced']);

        return response()->json([
            'message' => $success
                ? 'تم إنشاء الجدول الدراسي بنجاح لكل الحصص'
                : 'تم إنشاء الجدول بنجاح جزئياً - هناك حصص لم يمكن جدولتها، راجع التفاصيل',
            'created_count' => $result['created'],
            'unplaced' => $result['unplaced'],
        ]);
    }

    /** عرض الجدول الأسبوعي الكامل لفصل معيّن كشبكة (يوم × حصة) */
    public function sectionTimetable(Request $request, Section $section)
    {
        $academicYearId = $request->get('academic_year_id') ?? AcademicYear::current()?->id;

        $entries = ClassSchedule::with(['subject', 'teacher.user', 'timeSlot'])
            ->where('section_id', $section->id)
            ->where('academic_year_id', $academicYearId)
            ->get();

        return response()->json([
            'data' => [
                'section' => ['id' => $section->id, 'name' => $section->full_name],
                'time_slots' => TimeSlot::orderBy('period_number')->get(),
                'entries' => ClassScheduleResource::collection($entries),
            ],
        ]);
    }

    /** عرض الجدول الأسبوعي الكامل لمعلم معيّن كشبكة (يوم × حصة) */
    public function teacherTimetable(Request $request, Teacher $teacher)
    {
        $academicYearId = $request->get('academic_year_id') ?? AcademicYear::current()?->id;

        $entries = ClassSchedule::with(['subject', 'section.gradeLevel', 'timeSlot'])
            ->where('teacher_id', $teacher->id)
            ->where('academic_year_id', $academicYearId)
            ->get();

        return response()->json([
            'data' => [
                'teacher' => ['id' => $teacher->id, 'name' => $teacher->user->name],
                'time_slots' => TimeSlot::orderBy('period_number')->get(),
                'entries' => ClassScheduleResource::collection($entries),
                'weekly_load' => $entries->count(),
            ],
        ]);
    }

    /**
     * إضافة حصة يدوياً إلى الجدول (تُنشأ دائماً كـ is_locked=true حتى لا يمسّها
     * أي توليد تلقائي لاحق). تُرفض إن كان فيها أي تعارض.
     */
    public function store(StoreClassScheduleRequest $request)
    {
        $data = $request->validated();

        $conflict = $this->generator->hasManualConflict(
            $data['academic_year_id'], $data['section_id'], $data['teacher_id'],
            $data['day_of_week'], $data['time_slot_id']
        );

        if ($conflict) {
            return response()->json(['message' => $conflict], 422);
        }

        $entry = ClassSchedule::create([...$data, 'is_locked' => true]);

        return (new ClassScheduleResource($entry->load(['section', 'subject', 'teacher.user', 'timeSlot'])))
            ->additional(['message' => 'تمت إضافة الحصة بنجاح'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * تعديل حصة موجودة يدوياً (تغيير المعلم/اليوم/الوقت). تُثبَّت تلقائياً (is_locked=true)
     * بعد أي تعديل يدوي حتى لا تُعاد جدولتها عند التوليد التلقائي التالي.
     */
    public function update(UpdateClassScheduleRequest $request, ClassSchedule $classSchedule)
    {
        $data = $request->validated();

        $teacherId = $data['teacher_id'] ?? $classSchedule->teacher_id;
        $timeSlotId = $data['time_slot_id'] ?? $classSchedule->time_slot_id;
        $dayOfWeek = $data['day_of_week'] ?? $classSchedule->day_of_week;

        $conflict = $this->generator->hasManualConflict(
            $classSchedule->academic_year_id, $classSchedule->section_id, $teacherId,
            $dayOfWeek, $timeSlotId, excludeScheduleId: $classSchedule->id
        );

        if ($conflict) {
            return response()->json(['message' => $conflict], 422);
        }

        $classSchedule->update([
            'teacher_id' => $teacherId,
            'time_slot_id' => $timeSlotId,
            'day_of_week' => $dayOfWeek,
            'is_locked' => $data['is_locked'] ?? true,
        ]);

        return (new ClassScheduleResource($classSchedule->fresh(['section', 'subject', 'teacher.user', 'timeSlot'])))
            ->additional(['message' => 'تم تعديل الحصة بنجاح']);
    }

    public function destroy(ClassSchedule $classSchedule)
    {
        $classSchedule->delete();

        return response()->json(['message' => 'تم حذف الحصة من الجدول بنجاح']);
    }

    /** إلغاء تثبيت حصة يدوياً (تصبح قابلة لإعادة التوزيع عند التوليد التلقائي التالي) */
    public function unlock(ClassSchedule $classSchedule)
    {
        $classSchedule->update(['is_locked' => false]);

        return response()->json(['message' => 'تم إلغاء تثبيت الحصة، سيُعاد توزيعها عند التوليد التالي']);
    }
}
