<?php

namespace App\Services;

use App\Models\ClassSchedule;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\TeacherUnavailability;
use App\Models\TimeSlot;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * محرك الجدولة الذكي.
 *
 * الفكرة العامة: خوارزمية "جشعة" (Greedy) مع ترتيب ذكي للأولويات (المواد الأصعب
 * توزيعاً أولاً)، وخرائط إشغال (occupancy maps) في الذاكرة للتحقق الفوري من التعارض
 * بدل الرجوع لقاعدة البيانات في كل خطوة، مما يجعلها سريعة حتى مع مئات الحصص.
 *
 * القيود التي تُراعى:
 *  1) لا يوجد فصل (شعبة) له حصتان في نفس اليوم/نفس الوقت.
 *  2) لا يوجد معلم في فصلين مختلفين بنفس الوقت (نفس القيد مفروض أيضاً على مستوى
 *     قاعدة البيانات كخط دفاع ثانٍ - انظر migration class_schedules).
 *  3) عدد حصص كل مادة أسبوعياً يطابق ما هو محدد في خطة الصف (grade_level_subject).
 *  4) الفسحة مستبعدة تماماً (TimeSlot::teachingSlots() لا تُرجعها أصلاً).
 *  5) أوقات عدم توفر المعلم (teacher_unavailabilities) تُستبعد.
 *  6) الحصص المُثبَّتة يدوياً (is_locked = true) لا تُمس أبداً عند إعادة التوليد.
 *  7) (قيد تحسيني وليس إلزامياً) محاولة عدم تكرار نفس المادة أكثر من مرة في نفس
 *     اليوم لنفس الفصل قدر الإمكان، مع السماح بذلك كحل أخير إن لزم لاستيعاب كل الحصص.
 */
class TimetableGeneratorService
{
    /** أيام الدوام: الأحد إلى الخميس (عدّلها إن كانت مدرستك تعمل بأيام مختلفة) */
    private array $workingDays = [1, 2, 3, 4, 5];

    /** @var Collection<int, TimeSlot> الحصص التدريسية فقط (بدون الفسحة) */
    private Collection $teachingSlots;

    /** خريطة إشغال الفصل: [section_id][day][slot_id] = true */
    private array $sectionBusy = [];

    /** خريطة إشغال المعلم: [teacher_id][day][slot_id] = true */
    private array $teacherBusy = [];

    /** عدد مرات تدريس مادة معينة في يوم معين لفصل معين: [section_id][subject_id][day] = count */
    private array $sectionSubjectDayCount = [];

    /** عبء كل معلم الحالي (لتحقيق توازن عادل عند الاختيار بين عدة معلمين ممكنين) */
    private array $teacherLoad = [];

    /** أوقات عدم توفر كل معلم: [teacher_id]["day-slot"] = true */
    private array $teacherUnavailable = [];

    private array $unplaced = [];
    private int $createdCount = 0;

    public function __construct()
    {
        $this->teachingSlots = TimeSlot::teachingSlots();
    }

    /**
     * توليد الجدول الكامل لسنة دراسية معينة.
     *
     * @param  int  $academicYearId
     * @param  bool  $regenerate  إن كانت true تُحذف كل الحصص غير المُثبَّتة قبل التوليد من جديد
     * @param  int[]|null  $sectionIds  لتوليد فصول محددة فقط (اختياري) - null يعني كل الفصول
     * @return array{created:int, unplaced:array, teacher_load:array}
     */
    public function generate(int $academicYearId, bool $regenerate = true, ?array $sectionIds = null): array
    {
        return DB::transaction(function () use ($academicYearId, $regenerate, $sectionIds) {
            $this->resetState();

            $sections = Section::with('gradeLevel.subjects')
                ->where('academic_year_id', $academicYearId)
                ->when($sectionIds, fn ($q) => $q->whereIn('id', $sectionIds))
                ->get();

            if ($regenerate) {
                ClassSchedule::where('academic_year_id', $academicYearId)
                    ->when($sectionIds, fn ($q) => $q->whereIn('section_id', $sectionIds))
                    ->where('is_locked', false)
                    ->delete();
            }

            $this->loadTeacherUnavailability();
            $this->loadExistingOccupancy($academicYearId);

            // ترتيب الفصول: الصفوف الأصغر أولاً (يمكن تغييره، لا يؤثر على الصحة)
            $sections = $sections->sortBy(fn (Section $s) => [$s->gradeLevel->level_order, $s->name]);

            foreach ($sections as $section) {
                $this->scheduleSection($section, $academicYearId);
            }

            return [
                'created' => $this->createdCount,
                'unplaced' => $this->unplaced,
                'teacher_load' => $this->teacherLoad,
            ];
        });
    }

    private function resetState(): void
    {
        $this->sectionBusy = [];
        $this->teacherBusy = [];
        $this->sectionSubjectDayCount = [];
        $this->teacherLoad = [];
        $this->teacherUnavailable = [];
        $this->unplaced = [];
        $this->createdCount = 0;
    }

    /** تحميل أوقات عدم توفر كل المعلمين مرة واحدة في الذاكرة */
    private function loadTeacherUnavailability(): void
    {
        foreach (TeacherUnavailability::all() as $row) {
            $this->teacherUnavailable[$row->teacher_id][$row->day_of_week . '-' . $row->time_slot_id] = true;
        }
    }

    /**
     * تحميل الحصص الموجودة مسبقاً (المُثبَّتة يدوياً، أو الناتجة عن توليد سابق لفصول
     * أخرى لم تُشمل بهذا التوليد) في خرائط الإشغال حتى لا يقع المولّد الجديد في تعارض معها.
     */
    private function loadExistingOccupancy(int $academicYearId): void
    {
        $existing = ClassSchedule::where('academic_year_id', $academicYearId)->get();

        foreach ($existing as $entry) {
            $this->markBusy($entry->section_id, $entry->teacher_id, $entry->day_of_week, $entry->time_slot_id);
            $this->sectionSubjectDayCount[$entry->section_id][$entry->subject_id][$entry->day_of_week]
                = ($this->sectionSubjectDayCount[$entry->section_id][$entry->subject_id][$entry->day_of_week] ?? 0) + 1;
            $this->teacherLoad[$entry->teacher_id] = ($this->teacherLoad[$entry->teacher_id] ?? 0) + 1;
        }
    }

    private function scheduleSection(Section $section, int $academicYearId): void
    {
        // خطة المواد لهذا الصف: كل مادة مع عدد حصصها الأسبوعية
        $plan = $section->gradeLevel->subjects()->withPivot('weekly_periods')->get();

        // أولوية للمواد ذات الحصص الأكثر (الأصعب توزيعاً) - مبدأ "الأكثر تقييداً أولاً"
        $plan = $plan->sortByDesc(fn ($subject) => $subject->pivot->weekly_periods);

        foreach ($plan as $subject) {
            $weeklyPeriods = (int) $subject->pivot->weekly_periods;
            if ($weeklyPeriods < 1) {
                continue;
            }

            $teacher = $this->pickTeacher($subject->id, $section->id);

            if (! $teacher) {
                $this->unplaced[] = [
                    'section_id' => $section->id,
                    'section_name' => $section->full_name,
                    'subject_id' => $subject->id,
                    'subject_name' => $subject->name,
                    'reason' => 'لا يوجد معلم مؤهل متاح لهذه المادة (لم يُربط أي معلم بها بعد)',
                    'periods_missing' => $weeklyPeriods,
                ];
                continue;
            }

            $placed = $this->placePeriods($section, $subject->id, $teacher->id, $weeklyPeriods, $academicYearId);

            if ($placed < $weeklyPeriods) {
                $this->unplaced[] = [
                    'section_id' => $section->id,
                    'section_name' => $section->full_name,
                    'subject_id' => $subject->id,
                    'subject_name' => $subject->name,
                    'teacher_id' => $teacher->id,
                    'reason' => 'لا توجد أوقات كافية متاحة بدون تعارض (اختر معلماً إضافياً أو أعد توزيع الحصص)',
                    'periods_missing' => $weeklyPeriods - $placed,
                ];
            }
        }
    }

    /**
     * اختيار أفضل معلم متاح لمادة معينة: يفضّل معلماً درّس هذا الفصل نفس المادة
     * مسبقاً (استمرارية)، وإلا الأقل عبئاً حالياً بين كل المعلمين المؤهلين (توازن عادل).
     */
    private function pickTeacher(int $subjectId, int $sectionId): ?Teacher
    {
        // هل هناك معلم مثبّت مسبقاً (يدوياً) لنفس المادة في نفس الفصل؟ استمر معه.
        $existingTeacherId = ClassSchedule::where('section_id', $sectionId)
            ->where('subject_id', $subjectId)
            ->value('teacher_id');

        if ($existingTeacherId) {
            $teacher = Teacher::find($existingTeacherId);
            if ($teacher) {
                return $teacher;
            }
        }

        $eligible = Teacher::whereHas('subjects', fn ($q) => $q->where('subjects.id', $subjectId))->get();

        if ($eligible->isEmpty()) {
            return null;
        }

        // الأقل عبئاً أولاً، وضمن حد أقصى للحصص الأسبوعية لكل معلم
        return $eligible
            ->filter(fn (Teacher $t) => ($this->teacherLoad[$t->id] ?? 0) < $t->max_weekly_periods)
            ->sortBy(fn (Teacher $t) => $this->teacherLoad[$t->id] ?? 0)
            ->first() ?? $eligible->sortBy(fn (Teacher $t) => $this->teacherLoad[$t->id] ?? 0)->first();
    }

    /**
     * محاولة وضع $weeklyPeriods حصة لمادة معينة، وإرجاع عدد الحصص التي وُضعت فعلياً بنجاح.
     */
    private function placePeriods(Section $section, int $subjectId, int $teacherId, int $weeklyPeriods, int $academicYearId): int
    {
        $placedCount = 0;

        for ($i = 0; $i < $weeklyPeriods; $i++) {
            $slot = $this->findBestSlot($section->id, $teacherId, $subjectId);

            if (! $slot) {
                break; // لا مزيد من الأوقات المتاحة لهذه المادة
            }

            [$day, $timeSlotId] = $slot;

            ClassSchedule::create([
                'academic_year_id' => $academicYearId,
                'section_id' => $section->id,
                'subject_id' => $subjectId,
                'teacher_id' => $teacherId,
                'time_slot_id' => $timeSlotId,
                'day_of_week' => $day,
                'is_locked' => false,
            ]);

            $this->markBusy($section->id, $teacherId, $day, $timeSlotId);
            $this->sectionSubjectDayCount[$section->id][$subjectId][$day]
                = ($this->sectionSubjectDayCount[$section->id][$subjectId][$day] ?? 0) + 1;
            $this->teacherLoad[$teacherId] = ($this->teacherLoad[$teacherId] ?? 0) + 1;

            $placedCount++;
            $this->createdCount++;
        }

        return $placedCount;
    }

    /**
     * البحث عن أفضل (يوم، حصة) متاحة لمادة/فصل/معلم معيّنين.
     * الأولوية: يوم لم تُدرَّس فيه هذه المادة لهذا الفصل بعد (توزيع أوسع على الأسبوع)،
     * ثم أي يوم متاح آخر كحل بديل (يسمح بحصتين لنفس المادة بنفس اليوم عند الضرورة).
     */
    private function findBestSlot(int $sectionId, int $teacherId, int $subjectId): ?array
    {
        // المحاولة الأولى: أيام لم تُستخدم بعد لهذه المادة في هذا الفصل (الأفضل تربوياً)
        $candidate = $this->searchSlots($sectionId, $teacherId, function ($day) use ($sectionId, $subjectId) {
            return ($this->sectionSubjectDayCount[$sectionId][$subjectId][$day] ?? 0) === 0;
        });

        if ($candidate) {
            return $candidate;
        }

        // المحاولة الثانية (حل بديل): أي يوم متاح حتى لو تكررت فيه المادة
        return $this->searchSlots($sectionId, $teacherId, fn () => true);
    }

    private function searchSlots(int $sectionId, int $teacherId, callable $dayFilter): ?array
    {
        // خلط ترتيب الأيام قليلاً لتوزيع الحصص بشكل أكثر عدلاً عبر الأسبوع بدل حشرها في بداية الأسبوع دائماً
        $days = $this->workingDays;

        foreach ($days as $day) {
            if (! $dayFilter($day)) {
                continue;
            }

            foreach ($this->teachingSlots as $timeSlot) {
                if ($this->isBusy($sectionId, $teacherId, $day, $timeSlot->id)) {
                    continue;
                }

                if (isset($this->teacherUnavailable[$teacherId][$day . '-' . $timeSlot->id])) {
                    continue;
                }

                return [$day, $timeSlot->id];
            }
        }

        return null;
    }

    private function isBusy(int $sectionId, int $teacherId, int $day, int $timeSlotId): bool
    {
        return isset($this->sectionBusy[$sectionId][$day][$timeSlotId])
            || isset($this->teacherBusy[$teacherId][$day][$timeSlotId]);
    }

    private function markBusy(int $sectionId, int $teacherId, int $day, int $timeSlotId): void
    {
        $this->sectionBusy[$sectionId][$day][$timeSlotId] = true;
        $this->teacherBusy[$teacherId][$day][$timeSlotId] = true;
    }

    /**
     * التحقق من إمكانية وضع حصة معينة يدوياً دون تعارض - يُستخدم في التعديل اليدوي
     * (منفصل عن حالة المولّد الداخلية، يقرأ مباشرة من قاعدة البيانات لأنه يُستدعى خارج التوليد).
     */
    public function hasManualConflict(int $academicYearId, int $sectionId, int $teacherId, int $dayOfWeek, int $timeSlotId, ?int $excludeScheduleId = null): ?string
    {
        $sectionConflict = ClassSchedule::where('academic_year_id', $academicYearId)
            ->where('section_id', $sectionId)
            ->where('day_of_week', $dayOfWeek)
            ->where('time_slot_id', $timeSlotId)
            ->when($excludeScheduleId, fn ($q) => $q->where('id', '!=', $excludeScheduleId))
            ->exists();

        if ($sectionConflict) {
            return 'يوجد بالفعل حصة أخرى لهذا الفصل في نفس اليوم والوقت';
        }

        $teacherConflict = ClassSchedule::where('academic_year_id', $academicYearId)
            ->where('teacher_id', $teacherId)
            ->where('day_of_week', $dayOfWeek)
            ->where('time_slot_id', $timeSlotId)
            ->when($excludeScheduleId, fn ($q) => $q->where('id', '!=', $excludeScheduleId))
            ->exists();

        if ($teacherConflict) {
            return 'هذا المعلم لديه حصة أخرى في فصل مختلف بنفس اليوم والوقت';
        }

        $timeSlot = TimeSlot::find($timeSlotId);
        if ($timeSlot && $timeSlot->is_break) {
            return 'لا يمكن جدولة حصة في وقت الفسحة';
        }

        $unavailable = $this->teacherUnavailableFresh($teacherId);
        if (isset($unavailable[$dayOfWeek . '-' . $timeSlotId])) {
            return 'المعلم غير متاح في هذا الوقت حسب الأوقات المحظورة المسجّلة له';
        }

        return null; // لا يوجد تعارض
    }

    private function teacherUnavailableFresh(int $teacherId): array
    {
        return TeacherUnavailability::where('teacher_id', $teacherId)
            ->get()
            ->mapWithKeys(fn ($row) => [$row->day_of_week . '-' . $row->time_slot_id => true])
            ->toArray();
    }
}
