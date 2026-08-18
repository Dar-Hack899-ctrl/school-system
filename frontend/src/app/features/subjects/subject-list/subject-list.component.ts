import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { SubjectService } from '../../../core/services/subject.service';
import { Subject } from '../../../core/models/academic.model';
import { NotificationService } from '../../../shared/services/notification.service';
import { PaginationComponent } from '../../../shared/components/pagination/pagination.component';
import { ConfirmDialogService } from '../../../shared/ui/confirm-dialog/confirm-dialog.service';
import { debounceTime, Subject as RxSubject } from 'rxjs';

@Component({
  selector: 'app-subject-list',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink, PaginationComponent],
  templateUrl: './subject-list.component.html',
  styleUrl: './subject-list.component.css',
})
export class SubjectListComponent implements OnInit {
  readonly subjects = signal<Subject[]>([]);
  readonly loading = signal(false);
  readonly search = signal('');
  readonly currentPage = signal(1);
  readonly lastPage = signal(1);
  readonly total = signal(0);

  private readonly searchInput$ = new RxSubject<string>();

  constructor(
    private subjectService: SubjectService,
    private notify: NotificationService,
    private confirmDialog: ConfirmDialogService,
  ) {
    // تأخير بسيط (debounce) قبل تنفيذ البحث حتى لا يُرسل طلب مع كل حرف يُكتب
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
    this.subjectService
      .list({ search: this.search(), per_page: 15 })
      .subscribe({
        next: (res) => {
          this.subjects.set(res.data);
          if (res.meta) {
            this.currentPage.set(res.meta.current_page);
            this.lastPage.set(res.meta.last_page);
            this.total.set(res.meta.total);
          }
          this.loading.set(false);
        },
        error: () => {
          this.notify.error('تعذّر تحميل قائمة المواد');
          this.loading.set(false);
        },
      });
  }

  onPageChange(page: number): void {
    this.currentPage.set(page);
    this.fetch();
  }

  async remove(subject: Subject): Promise<void> {
    const confirmed = await this.confirmDialog.ask(`هل أنت متأكد من حذف مادة "${subject.name}"؟`);
    if (!confirmed) return;

    this.subjectService.delete(subject.id).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.fetch();
      },
      error: (err) => this.notify.error(err.error?.message ?? 'تعذّر حذف المادة'),
    });
  }
}
