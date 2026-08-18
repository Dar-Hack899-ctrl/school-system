export interface AcademicYear {
  id: number;
  name: string;
  start_date: string;
  end_date: string;
  is_current: boolean;
}

export interface Semester {
  id: number;
  academic_year_id: number;
  name: string;
  order: number;
  is_current: boolean;
}

export type GradeStage = 'primary' | 'middle' | 'secondary';

export interface GradeLevel {
  id: number;
  name: string;
  level_order: number;
  stage: GradeStage;
  stage_label?: string;
  sections_count?: number;
  subjects?: Subject[];
}

export interface Subject {
  id: number;
  name: string;
  code: string;
  color?: string | null;
  is_active: boolean;
  weekly_periods?: number; // تظهر فقط عند الجلب ضمن سياق صف دراسي معيّن
  teachers_count?: number;
}

export interface Section {
  id: number;
  name: string;
  full_name: string;
  capacity: number;
  academic_year_id: number;
  grade_level?: GradeLevel;
  homeroom_teacher?: Teacher;
  students_count?: number;
}

export interface Teacher {
  id: number;
  employee_number: string;
  specialization?: string | null;
  hire_date?: string | null;
  max_weekly_periods: number;
  user: {
    id: number;
    name: string;
    email: string;
    phone?: string | null;
    is_active: boolean;
  };
  subjects?: Subject[];
  homeroom_sections?: Section[];
  current_weekly_load?: number;
}

export interface Guardian {
  id: number;
  name: string;
  phone: string;
  job?: string | null;
  national_id?: string | null;
  relation?: string;
  is_primary?: boolean;
}

export type StudentStatus = 'active' | 'transferred' | 'graduated' | 'suspended';

export interface Student {
  id: number;
  student_number: string;
  gender: 'male' | 'female';
  gender_label?: string;
  birth_date?: string | null;
  national_id?: string | null;
  address?: string | null;
  enrollment_date?: string | null;
  status: StudentStatus;
  user: {
    id: number;
    name: string;
    email: string;
    phone?: string | null;
    is_active: boolean;
  };
  section?: Section;
  guardians?: Guardian[];
  attendance_rate?: number;
}
