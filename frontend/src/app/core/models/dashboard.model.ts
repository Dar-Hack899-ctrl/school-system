/** كل الأشكال الممكنة لاستجابة /dashboard/stats حسب دور المستخدم الحالي */

export interface AdminDashboardStats {
  role: 'admin';
  students_count: number;
  teachers_count: number;
  sections_count: number;
  subjects_count: number;
  today_attendance: { marked: number; present: number; rate: number | null };
  grades_entered_this_week: number;
}

export interface TeacherTodayClass {
  subject: string;
  section: string;
  period: number;
  time: string;
}

export interface TeacherDashboardStats {
  role: 'teacher';
  weekly_load: number;
  sections_taught: number;
  today_schedule: TeacherTodayClass[];
}

export interface StudentTodayClass {
  subject: string;
  teacher: string;
  period: number;
  time: string;
}

export interface StudentRecentGrade {
  subject: string;
  exam_type: string;
  score: number;
  max_score: number;
  percentage: number;
}

export interface StudentDashboardStats {
  role: 'student';
  attendance_rate: number | null;
  section_name: string | null;
  today_schedule: StudentTodayClass[];
  recent_grades: StudentRecentGrade[];
}

export interface ParentChildSummary {
  id: number;
  name: string;
  section: string | null;
  attendance_rate: number;
}

export interface ParentDashboardStats {
  role: 'parent';
  children: ParentChildSummary[];
}

export type DashboardStats = AdminDashboardStats | TeacherDashboardStats | StudentDashboardStats | ParentDashboardStats;
