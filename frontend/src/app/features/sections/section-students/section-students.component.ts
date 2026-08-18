import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { SectionService } from '../../../core/services/section.service';
import { StudentService } from '../../../core/services/student.service';
import { Section, Student } from '../../../core/models/academic.model';
import { NotificationService } from '../../../shared/services/notification.service';
import { ConfirmDialogService } from '../../../shared/ui/confirm-dialog/confirm-dialog.service';
import { debounceTime, Subject as RxSubject } from 'rxjs';

/**
 * شاشة توزيع الطلاب على فصل معيّن: تعرض طلاب الفصل الحاليين (مع إمكانية نقلهم خارجه)،
 * وتتيح البحث عن أي طالب في المدرسة (بلا فصل أو من فصل آخر) وإضافته لهذا الفصل،
 * مع التحقق من عدم تجاوز السعة القصوى (الباك إند يرفض الطلب لو تجاوزت السعة أصلاً،
 * لكن نعرض هنا تحذيراً استباقياً لتجربة استخدام أوضح).
 */
@Component({
  selector: 'app-section-students',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  templateUrl: './section-students.component.html',
  styleUrl: './section-students.component.css',
})
export class SectionStudentsComponent implements OnInit {
  readonly section = signal<Section | null>(null);
  readonly currentStudents = signal<Student[]>([]);
  readonly searchResults = signal<Student[]>([]);
  readonly searchTerm = signal('');
  readonly selectedToAdd = signal<Set<number>>(new Set());
  readonly loading = signal(false);
  readonly searching = signal(false);
  readonly saving = signal(false);

  private sectionId!: number;
  private readonly searchInput$ = new RxSubject<string>();

  get availableSeats(): number {
    const section = this.section();
    if (!section) return 0;
    return section.capacity - this.currentStudents().length;
  }

  constructor(
    private sectionService: SectionService,
    private studentService: StudentService,
    private notify: NotificationService,
    private confirmDialog: ConfirmDialogService,
    private route: ActivatedRoute,
    private router: Router,
  ) {
    this.searchInput$.pipe(debounceTime(350)).subscribe((term) => {
      this.searchTerm.set(term);
      this.runSearch();
    });
  }

  ngOnInit(): void {
    this.sectionId = Number(this.route.snapshot.paramMap.get('id'));
    this.loadSection();
    this.loadCurrentStudents();
  }

  private loadSection(): void {
    this.sectionService.get(this.sectionId).subscribe({
      next: (res) => this.section.set(res.data),
      error: () => this.notify.error('تعذّر تحميل بيانات الفصل'),
    });
  }

  private loadCurrentStudents(): void {
    this.loading.set(true);
    this.sectionService.students(this.sectionId).subscribe({
      next: (res) => {
        this.currentStudents.set(res.data);
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل طلاب الفصل');
        this.loading.set(false);
      },
    });
  }

  onSearchChange(value: string): void {
    this.searchInput$.next(value);
  }

  private runSearch(): void {
    if (!this.searchTerm().trim()) {
      this.searchResults.set([]);
      return;
    }

    this.searching.set(true);
    this.studentService.list({ search: this.searchTerm(), per_page: 10 }).subscribe({
      next: (res) => {
        // استبعاد من هم بالفعل في هذا الفصل من نتائج البحث
        const currentIds = new Set(this.currentStudents().map((s) => s.id));
        this.searchResults.set(res.data.filter((s) => !currentIds.has(s.id)));
        this.searching.set(false);
      },
      error: () => this.searching.set(false),
    });
  }

  toggleSelect(studentId: number): void {
    const current = new Set(this.selectedToAdd());
    current.has(studentId) ? current.delete(studentId) : current.add(studentId);
    this.selectedToAdd.set(current);
  }

  addSelected(): void {
    const ids = Array.from(this.selectedToAdd());
    if (ids.length === 0) return;

    if (ids.length > this.availableSeats) {
      this.notify.error(`السعة المتاحة ${this.availableSeats} فقط، اخترت ${ids.length} طالباً`);
      return;
    }

    this.saving.set(true);
    this.sectionService.assignStudents(this.sectionId, ids).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.selectedToAdd.set(new Set());
        this.searchResults.set([]);
        this.searchTerm.set('');
        this.loadCurrentStudents();
        this.saving.set(false);
      },
      error: (err) => {
        this.notify.error(err.error?.message ?? 'تعذّر توزيع الطلاب');
        this.saving.set(false);
      },
    });
  }

  async removeFromSection(student: Student): Promise<void> {
    const confirmed = await this.confirmDialog.ask(`هل تريد نقل "${student.user.name}" خارج هذا الفصل؟`);
    if (!confirmed) return;

    this.studentService.update(student.id, { section_id: null }).subscribe({
      next: () => {
        this.notify.success('تم نقل الطالب خارج الفصل');
        this.loadCurrentStudents();
      },
      error: (err) => this.notify.error(err.error?.message ?? 'تعذّر تنفيذ العملية'),
    });
  }
}
