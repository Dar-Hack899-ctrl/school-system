export type AttendanceStatus = 'present' | 'absent' | 'late' | 'excused';

export interface AttendanceRecord {
  student_id: number;
  student_number: string;
  student_name: string;
  status: AttendanceStatus | null;
  notes?: string | null;
}

export interface ExamType {
  id: number;
  name: string;
  weight_percent: number;
}

export interface GradeEntryRow {
  student_id: number;
  student_number: string;
  student_name: string;
  score: number | null;
  max_score: number | null;
}

export interface StudentTranscriptSubject {
  subject_id: number;
  subject_name: string;
  entries: { exam_type: { name: string }; score: number; max_score: number; percentage: number }[];
  final_percentage: number | null;
}

export interface StudentTranscript {
  student_id: number;
  student_number: string;
  student_name: string;
  semester_id: number;
  subjects: StudentTranscriptSubject[];
  overall_average: number | null;
}
