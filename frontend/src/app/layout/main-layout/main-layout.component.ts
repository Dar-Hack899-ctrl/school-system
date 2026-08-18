import { Component, computed, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { AuthService } from '../../core/services/auth.service';
import { UserRole } from '../../core/models/user.model';

interface NavItem {
  label: string;
  icon: string;
  path: string;
  roles?: UserRole[]; // فارغة = ظاهرة لكل الأدوار
}

/**
 * القالب الرئيسي لكل الشاشات الداخلية: شريط جانبي (بروابط تُفلتَر حسب دور المستخدم)
 * + شريط علوي فيه اسم المستخدم وزر تسجيل الخروج + منطقة المحتوى (router-outlet).
 * قائمة الروابط أدناه تحوي بالفعل مسارات المراحل القادمة (معطّلة الظهور فعلياً حتى
 * تُبنى صفحاتها، فقط أضف loadComponent المطابق في app.routes.ts عند بنائها).
 */
@Component({
  selector: 'app-main-layout',
  standalone: true,
  imports: [CommonModule, RouterOutlet, RouterLink, RouterLinkActive],
  templateUrl: './main-layout.component.html',
  styleUrl: './main-layout.component.css',
})
export class MainLayoutComponent {
  readonly sidebarOpen = signal(true);
  readonly currentUser = this.authService.currentUser;

  private readonly allNavItems: NavItem[] = [
    { label: 'لوحة التحكم', icon: '🏠', path: '/dashboard' },
    { label: 'الطلاب', icon: '🎓', path: '/students', roles: ['admin', 'staff', 'teacher'] },
    { label: 'المعلمون', icon: '👩‍🏫', path: '/teachers', roles: ['admin', 'staff'] },
    { label: 'الصفوف والفصول', icon: '🏫', path: '/sections', roles: ['admin', 'staff'] },
    { label: 'المواد الدراسية', icon: '📚', path: '/subjects', roles: ['admin', 'staff'] },
    { label: 'توليد الجدول', icon: '⚡', path: '/timetable', roles: ['admin', 'staff'] },
    { label: 'جدول الفصل', icon: '🗓️', path: '/timetable/section', roles: ['admin', 'staff', 'teacher', 'student', 'parent'] },
    { label: 'جدول المعلم', icon: '📅', path: '/timetable/teacher', roles: ['admin', 'staff', 'teacher'] },
    { label: 'الحضور والغياب', icon: '✅', path: '/attendance', roles: ['admin', 'staff', 'teacher'] },
    { label: 'تقرير الحضور', icon: '📋', path: '/attendance/report', roles: ['admin', 'staff', 'teacher'] },
    { label: 'رصد الدرجات', icon: '📝', path: '/grades', roles: ['admin', 'staff', 'teacher'] },
    { label: 'كشف الدرجات', icon: '🧾', path: '/grades/transcript', roles: ['admin', 'staff', 'teacher', 'student', 'parent'] },
    { label: 'ترتيب الطلاب', icon: '🏆', path: '/grades/ranking', roles: ['admin', 'staff', 'teacher'] },
    { label: 'التقارير', icon: '📊', path: '/reports', roles: ['admin', 'staff'] },
  ];

  readonly visibleNavItems = computed(() => {
    const role = this.currentUser()?.role;
    if (!role) return [];
    return this.allNavItems.filter((item) => !item.roles || item.roles.includes(role));
  });

  readonly roleLabel = computed(() => {
    const labels: Record<UserRole, string> = {
      admin: 'مدير النظام',
      staff: 'الإدارة',
      teacher: 'معلم',
      student: 'طالب',
      parent: 'ولي أمر',
    };
    const role = this.currentUser()?.role;
    return role ? labels[role] : '';
  });

  constructor(private authService: AuthService) {}

  toggleSidebar(): void {
    this.sidebarOpen.set(!this.sidebarOpen());
  }

  logout(): void {
    this.authService.logout();
  }
}
