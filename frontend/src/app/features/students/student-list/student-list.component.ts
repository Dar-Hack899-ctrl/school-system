import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { debounceTime, Subject as RxSubject } from 'rxjs';
import { StudentService } from '../../../core/services/student.service';
import { GradeLevelService } from '../../../core/services/grade-level.service';
import { Student, GradeLevel, StudentStatus } from '../../../core/models/academic.model';
import { NotificationService } from '../../../shared/services/notification.service';
import { ConfirmDialogService } from '../../../shared/ui/confirm-dialog/confirm-dialog.service';
import { PaginationComponent } from '../../../shared/components/pagination/pagination.component';

const STATUS_LABELS: Record<StudentStatus, string> = {
  active: 'نشط',
  transferred: 'منقول',
  graduated: 'متخرج',
  suspended: 'موقوف',
};

@Component({
  selector: 'app-student-list',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink, PaginationComponent],
  templateUrl: './student-list.component.html',
  styleUrl: './student-list.component.css',
})
export class StudentListComponent implements OnInit {
  readonly students = signal<Student[]>([]);
  readonly gradeLevels = signal<GradeLevel[]>([]);
  readonly loading = signal(false);
  readonly search = signal('');
  readonly selectedGradeLevelId = signal<number | null>(null);
  readonly selectedStatus = signal<StudentStatus | ''>('');
  readonly currentPage = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);

  readonly statusLabels = STATUS_LABELS;

  private readonly searchInput$ = new RxSubject<string>();

  constructor(
    private studentService: StudentService,
    private gradeLevelService: GradeLevelService,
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
    this.gradeLevelService.list().subscribe((res) => this.gradeLevels.set(res.data));
    this.fetch();
  }

  onSearchChange(value: string): void {
    this.searchInput$.next(value);
  }

  onGradeLevelFilterChange(value: string): void {
    this.selectedGradeLevelId.set(value ? Number(value) : null);
    this.currentPage.set(1);
    this.fetch();
  }

  onStatusFilterChange(value: string): void {
    this.selectedStatus.set(value as StudentStatus | '');
    this.currentPage.set(1);
    this.fetch();
  }

  fetch(): void {
    this.loading.set(true);
    this.studentService
      .list({
        search: this.search() || undefined,
        grade_level_id: this.selectedGradeLevelId() ?? undefined,
        status: this.selectedStatus() || undefined,
        page: this.currentPage(),
        per_page: 15,
      })
      .subscribe({
        next: (res) => {
          this.students.set(res.data);
          this.currentPage.set(res.meta.current_page);
          this.lastPage.set(res.meta.last_page);
          this.total.set(res.meta.total);
          this.loading.set(false);
        },
        error: () => {
          this.notify.error('تعذّر تحميل قائمة الطلاب');
          this.loading.set(false);
        },
      });
  }

  onPageChange(page: number): void {
    this.currentPage.set(page);
    this.fetch();
  }

  async remove(student: Student): Promise<void> {
    const confirmed = await this.confirmDialog.ask(`هل أنت متأكد من حذف الطالب "${student.user.name}"؟`);
    if (!confirmed) return;

    this.studentService.delete(student.id).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.fetch();
      },
      error: (err) => this.notify.error(err.error?.message ?? 'تعذّر حذف الطالب'),
    });
  }
}
