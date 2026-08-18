import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { debounceTime, Subject as RxSubject } from 'rxjs';
import { TeacherService } from '../../../core/services/teacher.service';
import { Teacher } from '../../../core/models/academic.model';
import { NotificationService } from '../../../shared/services/notification.service';
import { PaginationComponent } from '../../../shared/components/pagination/pagination.component';
import { ConfirmDialogService } from '../../../shared/ui/confirm-dialog/confirm-dialog.service';

@Component({
  selector: 'app-teacher-list',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink, PaginationComponent],
  templateUrl: './teacher-list.component.html',
  styleUrl: './teacher-list.component.css',
})
export class TeacherListComponent implements OnInit {
  readonly teachers = signal<Teacher[]>([]);
  readonly loading = signal(false);
  readonly search = signal('');
  readonly currentPage = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);

  private readonly searchInput$ = new RxSubject<string>();

  constructor(
    private teacherService: TeacherService,
    private notify: NotificationService,
    private confirmDialog: ConfirmDialogService,
  ) {
    this.searchInput$.pipe(debounceTime(350)).subscribe((value) => {
      this.search.set(value);
      this.currentPage.set(1);
      this.fetch();
    });
  }

  ngOnInit(): void {
    this.fetch();
  }

  onSearchChange(value: string): void {
    this.searchInput$.next(value);
  }

  fetch(): void {
    this.loading.set(true);
    this.teacherService.list({ search: this.search(), per_page: 15, page: this.currentPage() }).subscribe({
      next: (res) => {
        this.teachers.set(res.data);
        this.currentPage.set(res.meta.current_page);
        this.lastPage.set(res.meta.last_page);
        this.total.set(res.meta.total);
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل قائمة المعلمين');
        this.loading.set(false);
      },
    });
  }

  onPageChange(page: number): void {
    this.currentPage.set(page);
    this.fetch();
  }

  async remove(teacher: Teacher): Promise<void> {
    const confirmed = await this.confirmDialog.ask(`هل أنت متأكد من حذف المعلم "${teacher.user.name}"؟`);
    if (!confirmed) return;

    this.teacherService.delete(teacher.id).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.fetch();
      },
      error: (err) => this.notify.error(err.error?.message ?? 'تعذّر حذف المعلم'),
    });
  }
}
