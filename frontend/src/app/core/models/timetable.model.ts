export interface TimeSlot {
  id: number;
  period_number: number;
  start_time: string;
  end_time: string;
  is_break: boolean;
  label?: string | null;
}

export interface ClassScheduleEntry {
  id: number;
  day_of_week: number; // 1=الأحد ... 5=الخميس
  day_name: string;
  is_locked: boolean;
  section?: { id: number; name: string };
  subject?: { id: number; name: string; color?: string | null };
  teacher?: { id: number; name: string };
  time_slot?: { id: number; period_number: number; start_time: string; end_time: string; label?: string | null };
}

export interface SectionTimetable {
  section: { id: number; name: string };
  time_slots: TimeSlot[];
  entries: ClassScheduleEntry[];
}

export interface TeacherTimetable {
  teacher: { id: number; name: string };
  time_slots: TimeSlot[];
  entries: ClassScheduleEntry[];
  weekly_load: number;
}

export interface UnplacedEntry {
  section_id: number;
  section_name: string;
  subject_id: number;
  subject_name: string;
  teacher_id?: number;
  reason: string;
  periods_missing: number;
}

export interface GenerateTimetableResult {
  message: string;
  created_count: number;
  unplaced: UnplacedEntry[];
}

/** أيام الأسبوع الدراسي - تطابق ClassSchedule::DAYS في الـ Backend */
export const WEEK_DAYS: { value: number; label: string }[] = [
  { value: 1, label: 'الأحد' },
  { value: 2, label: 'الاثنين' },
  { value: 3, label: 'الثلاثاء' },
  { value: 4, label: 'الأربعاء' },
  { value: 5, label: 'الخميس' },
];
