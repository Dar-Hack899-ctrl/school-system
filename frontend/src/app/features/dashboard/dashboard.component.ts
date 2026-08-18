import { Component, OnInit, computed, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../core/services/auth.service';
import { DashboardService } from '../../core/services/dashboard.service';
import {
  AdminDashboardStats,
  DashboardStats,
  ParentDashboardStats,
  StudentDashboardStats,
  TeacherDashboardStats,
} from '../../core/models/dashboard.model';

/**
 * لوحة تحكم حقيقية بإحصائيات فعلية من الخادم، بمحتوى مختلف تماماً حسب دور
 * المستخدم الحالي (وليس نفس الشاشة للجميع): الإدارة ترى أرقام المدرسة، المعلم
 * يرى جدول يومه، الطالب يرى حضوره ودرجاته الأخيرة، ولي الأمر يرى ملخص أبنائه.
 */
@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [CommonModule, RouterLink],
  templateUrl: './dashboard.component.html',
  styleUrl: './dashboard.component.css',
})
export class DashboardComponent implements OnInit {
  readonly currentUser = this.authService.currentUser;
  readonly stats = signal<DashboardStats | null>(null);
  readonly loading = signal(true);

  readonly welcomeMessage = computed(() => {
    const hour = new Date().getHours();
    return hour < 12 ? 'صباح الخير' : 'مساء الخير';
  });

  // Getters مساعدة لتضييق النوع (type narrowing) داخل القالب بسهولة
  get adminStats(): AdminDashboardStats | null {
    const s = this.stats();
    return s?.role === 'admin' ? s : null;
  }

  get teacherStats(): TeacherDashboardStats | null {
    const s = this.stats();
    return s?.role === 'teacher' ? s : null;
  }

  get studentStats(): StudentDashboardStats | null {
    const s = this.stats();
    return s?.role === 'student' ? s : null;
  }

  get parentStats(): ParentDashboardStats | null {
    const s = this.stats();
    return s?.role === 'parent' ? s : null;
  }

  constructor(
    private authService: AuthService,
    private dashboardService: DashboardService,
  ) {}

  ngOnInit(): void {
    this.dashboardService.stats().subscribe({
      next: (res) => {
        this.stats.set(res.data);
        this.loading.set(false);
      },
      error: () => this.loading.set(false),
    });
  }

  rateClass(rate: number | null): string {
    if (rate === null) return 'badge-muted';
    if (rate >= 90) return 'badge-success';
    if (rate >= 75) return 'badge-warning';
    return 'badge-danger';
  }
}
