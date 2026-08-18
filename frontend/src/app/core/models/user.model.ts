export type UserRole = 'admin' | 'staff' | 'teacher' | 'student' | 'parent';

export interface User {
  id: number;
  name: string;
  email: string;
  role: UserRole;
  avatar?: string | null;
  is_active?: boolean;
  // حقول إضافية تظهر حسب الدور (يُرجعها AuthController::formatUser في الـ Backend)
  teacher_id?: number;
  student_id?: number;
  section_id?: number;
  guardian_id?: number;
}

export interface LoginResponse {
  message: string;
  token: string;
  user: User;
}
