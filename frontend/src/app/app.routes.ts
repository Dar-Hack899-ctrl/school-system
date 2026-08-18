import { Routes } from '@angular/router';
import { authGuard, guestGuard } from './core/guards/auth.guard';
import { roleGuard } from './core/guards/role.guard';

/**
 * هيكل التوجيه: صفحة الدخول مستقلة (بدون القالب الرئيسي)، وكل الصفحات الداخلية
 * تُحمَّل داخل MainLayoutComponent (بها الشريط الجانبي والرأس) ومحمية بـ authGuard.
 *
 * كل صفحة تُستخدم Lazy Loading (loadComponent) حتى لا يُحمَّل المتصفح كود كل
 * الشاشات دفعة واحدة عند فتح التطبيق - فقط الصفحة التي يفتحها المستخدم فعلياً.
 *
 * ملاحظة: صفحات الجدولة/الحضور/الدرجات/التقارير ستُضاف هنا تباعاً في المراحل
 * القادمة بنفس النمط الموضّح أدناه.
 */
export const routes: Routes = [
  {
    path: 'login',
    canActivate: [guestGuard],
    loadComponent: () => import('./features/auth/login/login.component').then((m) => m.LoginComponent),
  },
  {
    path: '',
    canActivate: [authGuard],
    loadComponent: () => import('./layout/main-layout/main-layout.component').then((m) => m.MainLayoutComponent),
    children: [
      { path: '', pathMatch: 'full', redirectTo: 'dashboard' },
      {
        path: 'dashboard',
        loadComponent: () => import('./features/dashboard/dashboard.component').then((m) => m.DashboardComponent),
        title: 'لوحة التحكم',
      },

      /* ===================== الطلاب ===================== */
      {
        path: 'students',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff', 'teacher'] },
        loadComponent: () =>
          import('./features/students/student-list/student-list.component').then((m) => m.StudentListComponent),
        title: 'الطلاب',
      },
      {
        path: 'students/new',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/students/student-form/student-form.component').then((m) => m.StudentFormComponent),
        title: 'إضافة طالب',
      },
      {
        path: 'students/:id/edit',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/students/student-form/student-form.component').then((m) => m.StudentFormComponent),
        title: 'تعديل طالب',
      },

      /* ===================== المعلمون ===================== */
      {
        path: 'teachers',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/teachers/teacher-list/teacher-list.component').then((m) => m.TeacherListComponent),
        title: 'المعلمون',
      },
      {
        path: 'teachers/new',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/teachers/teacher-form/teacher-form.component').then((m) => m.TeacherFormComponent),
        title: 'إضافة معلم',
      },
      {
        path: 'teachers/:id/edit',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/teachers/teacher-form/teacher-form.component').then((m) => m.TeacherFormComponent),
        title: 'تعديل معلم',
      },

      /* ===================== الصفوف والفصول ===================== */
      {
        path: 'sections',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/sections/section-list/section-list.component').then((m) => m.SectionListComponent),
        title: 'الصفوف والفصول',
      },
      {
        path: 'sections/new',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/sections/section-form/section-form.component').then((m) => m.SectionFormComponent),
        title: 'إضافة فصل',
      },
      {
        path: 'sections/:id/edit',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/sections/section-form/section-form.component').then((m) => m.SectionFormComponent),
        title: 'تعديل فصل',
      },
      {
        path: 'sections/:id/students',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/sections/section-students/section-students.component').then(
            (m) => m.SectionStudentsComponent,
          ),
        title: 'طلاب الفصل',
      },

      /* ===================== المواد الدراسية ===================== */
      {
        path: 'subjects',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/subjects/subject-list/subject-list.component').then((m) => m.SubjectListComponent),
        title: 'المواد الدراسية',
      },
      {
        path: 'subjects/new',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/subjects/subject-form/subject-form.component').then((m) => m.SubjectFormComponent),
        title: 'إضافة مادة',
      },
      {
        path: 'subjects/:id/edit',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/subjects/subject-form/subject-form.component').then((m) => m.SubjectFormComponent),
        title: 'تعديل مادة',
      },

      /* ===================== الجدول الدراسي ===================== */
      {
        path: 'timetable',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff'] },
        loadComponent: () =>
          import('./features/timetable/timetable-generator/timetable-generator.component').then(
            (m) => m.TimetableGeneratorComponent,
          ),
        title: 'توليد الجدول الدراسي',
      },
      {
        path: 'timetable/section',
        loadComponent: () =>
          import('./features/timetable/section-timetable/section-timetable.component').then(
            (m) => m.SectionTimetableComponent,
          ),
        title: 'جدول الفصل',
      },
      {
        path: 'timetable/section/:id',
        loadComponent: () =>
          import('./features/timetable/section-timetable/section-timetable.component').then(
            (m) => m.SectionTimetableComponent,
          ),
        title: 'جدول الفصل',
      },
      {
        path: 'timetable/teacher',
        loadComponent: () =>
          import('./features/timetable/teacher-timetable/teacher-timetable.component').then(
            (m) => m.TeacherTimetableComponent,
          ),
        title: 'جدول المعلم',
      },
      {
        path: 'timetable/teacher/:id',
        loadComponent: () =>
          import('./features/timetable/teacher-timetable/teacher-timetable.component').then(
            (m) => m.TeacherTimetableComponent,
          ),
        title: 'جدول المعلم',
      },

      /* ===================== الحضور والغياب ===================== */
      {
        path: 'attendance',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff', 'teacher'] },
        loadComponent: () =>
          import('./features/attendance/attendance-entry/attendance-entry.component').then(
            (m) => m.AttendanceEntryComponent,
          ),
        title: 'تسجيل الحضور',
      },
      {
        path: 'attendance/report',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff', 'teacher'] },
        loadComponent: () =>
          import('./features/attendance/attendance-report/attendance-report.component').then(
            (m) => m.AttendanceReportComponent,
          ),
        title: 'تقرير الحضور',
      },

      /* ===================== الدرجات ===================== */
      {
        path: 'grades',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff', 'teacher'] },
        loadComponent: () =>
          import('./features/grades/grade-entry/grade-entry.component').then((m) => m.GradeEntryComponent),
        title: 'رصد الدرجات',
      },
      {
        path: 'grades/transcript',
        loadComponent: () =>
          import('./features/grades/student-transcript/student-transcript.component').then(
            (m) => m.StudentTranscriptComponent,
          ),
        title: 'كشف الدرجات',
      },
      {
        path: 'grades/ranking',
        canActivate: [roleGuard],
        data: { roles: ['admin', 'staff', 'teacher'] },
        loadComponent: () =>
          import('./features/grades/section-ranking/section-ranking.component').then(
            (m) => m.SectionRankingComponent,
          ),
        title: 'ترتيب الطلاب',
      },

      // سيُضاف هنا لاحقاً بنفس النمط: reports
    ],
  },
  { path: '**', redirectTo: 'dashboard' },
];
