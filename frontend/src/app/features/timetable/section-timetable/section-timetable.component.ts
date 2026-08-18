import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute } from '@angular/router';
import { TimetableService } from '../../../core/services/timetable.service';
import { SectionService } from '../../../core/services/section.service';
import { SubjectService } from '../../../core/services/subject.service';
import { TeacherService } from '../../../core/services/teacher.service';
import { AuthService } from '../../../core/services/auth.service';
import { Section, Subject, Teacher } from '../../../core/models/academic.model';
import { ClassScheduleEntry, SectionTimetable, WEEK_DAYS } from '../../../core/models/timetable.model';
import { NotificationService } from '../../../shared/services/notification.service';
import { ConfirmDialogService } from '../../../shared/ui/confirm-dialog/confirm-dialog.service';
import { ModalComponent } from '../../../shared/ui/modal/modal.component';
import { TimetableGridComponent, CellClickEvent } from '../../../shared/components/timetable-grid/timetable-grid.component';

/**
 * عرض جدول فصل معيّن كشبكة أسبوعية، مع إمكانية التعديل اليدوي الكامل لمن يملك
 * صلاحية (admin/staff): النقر على أي خلية فارغة يفتح نموذج إضافة حصة، والنقر
 * على خلية بها حصة موجودة يفتح خيارات تعديل المعلم أو حذف الحصة أو إلغاء تثبيتها.
 */
@Component({
  selector: 'app-section-timetable',
  standalone: true,
  imports: [CommonModule, FormsModule, ModalComponent, TimetableGridComponent],
  templateUrl: './section-timetable.component.html',
  styleUrl: './section-timetable.component.css',
})
export class SectionTimetableComponent implements OnInit {
  readonly sections = signal<Section[]>([]);
  readonly selectedSectionId = signal<number | null>(null);
  readonly timetable = signal<SectionTimetable | null>(null);
  readonly loading = signal(false);

  readonly canEdit = this.authService.hasRole('admin', 'staff');

  // نموذج التعديل/الإضافة داخل النافذة المنبثقة
  readonly showEditModal = signal(false);
  readonly modalDay = signal(0);
  readonly modalTimeSlotId = signal(0);
  readonly modalEntry = signal<ClassScheduleEntry | null>(null);
  readonly subjects = signal<Subject[]>([]);
  readonly eligibleTeachers = signal<Teacher[]>([]);
  readonly selectedSubjectId = signal<number | null>(null);
  readonly selectedTeacherId = signal<number | null>(null);
  readonly saving = signal(false);

  readonly weekDays = WEEK_DAYS;

  constructor(
    private timetableService: TimetableService,
    private sectionService: SectionService,
    private subjectService: SubjectService,
    private teacherService: TeacherService,
    private authService: AuthService,
    private notify: NotificationService,
    private confirmDialog: ConfirmDialogService,
    private route: ActivatedRoute,
  ) {}

  ngOnInit(): void {
    this.sectionService.list().subscribe((res) => {
      this.sections.set(res.data);

      const idParam = this.route.snapshot.paramMap.get('id');
      const initialId = idParam ? Number(idParam) : res.data[0]?.id ?? null;
      if (initialId) {
        this.selectedSectionId.set(initialId);
        this.loadTimetable();
      }
    });

    this.subjectService.list({ per_page: 100 }).subscribe((res) => this.subjects.set(res.data));
  }

  onSectionChange(value: string): void {
    this.selectedSectionId.set(value ? Number(value) : null);
    this.loadTimetable();
  }

  loadTimetable(): void {
    const id = this.selectedSectionId();
    if (!id) return;

    this.loading.set(true);
    this.timetableService.sectionTimetable(id).subscribe({
      next: (res) => {
        this.timetable.set(res.data);
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل جدول الفصل');
        this.loading.set(false);
      },
    });
  }

  onCellClick(event: CellClickEvent): void {
    if (!this.canEdit) return;

    this.modalDay.set(event.day);
    this.modalTimeSlotId.set(event.timeSlot.id);
    this.modalEntry.set(event.entry);
    this.selectedSubjectId.set(event.entry?.subject?.id ?? null);
    this.selectedTeacherId.set(event.entry?.teacher?.id ?? null);
    this.eligibleTeachers.set([]);

    if (event.entry?.subject?.id) {
      this.loadEligibleTeachers(event.entry.subject.id);
    }

    this.showEditModal.set(true);
  }

  onSubjectChange(value: string): void {
    const subjectId = value ? Number(value) : null;
    this.selectedSubjectId.set(subjectId);
    this.selectedTeacherId.set(null);
    if (subjectId) {
      this.loadEligibleTeachers(subjectId);
    } else {
      this.eligibleTeachers.set([]);
    }
  }

  private loadEligibleTeachers(subjectId: number): void {
    this.teacherService.list({ subject_id: subjectId, per_page: 100 }).subscribe((res) => this.eligibleTeachers.set(res.data));
  }

  closeModal(): void {
    this.showEditModal.set(false);
  }

  saveEntry(): void {
    const sectionId = this.selectedSectionId();
    const subjectId = this.selectedSubjectId();
    const teacherId = this.selectedTeacherId();

    if (!sectionId || !subjectId || !teacherId) {
      this.notify.error('اختر المادة والمعلم');
      return;
    }

    this.saving.set(true);
    const existing = this.modalEntry();

    const request$ = existing
      ? this.timetableService.updateEntry(existing.id, { teacher_id: teacherId })
      : this.timetableService.createEntry({
          academic_year_id: this.currentAcademicYearId(),
          section_id: sectionId,
          subject_id: subjectId,
          teacher_id: teacherId,
          time_slot_id: this.modalTimeSlotId(),
          day_of_week: this.modalDay(),
        });

    request$.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.saving.set(false);
        this.closeModal();
        this.loadTimetable();
      },
      error: (err) => {
        this.saving.set(false);
        this.notify.error(err.error?.message ?? 'تعذّر حفظ الحصة');
      },
    });
  }

  async deleteEntry(): Promise<void> {
    const entry = this.modalEntry();
    if (!entry) return;

    const confirmed = await this.confirmDialog.ask('هل تريد حذف هذه الحصة من الجدول؟');
    if (!confirmed) return;

    this.timetableService.deleteEntry(entry.id).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.closeModal();
        this.loadTimetable();
      },
      error: (err) => this.notify.error(err.error?.message ?? 'تعذّر حذف الحصة'),
    });
  }

  unlockEntry(): void {
    const entry = this.modalEntry();
    if (!entry) return;

    this.timetableService.unlockEntry(entry.id).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.closeModal();
        this.loadTimetable();
      },
      error: (err) => this.notify.error(err.error?.message ?? 'تعذّر إلغاء التثبيت'),
    });
  }

  dayLabel(day: number): string {
    return this.weekDays.find((d) => d.value === day)?.label ?? '';
  }

  /** السنة الدراسية الحالية تُستخرج من قائمة الفصول المحمَّلة (كلها لنفس السنة الحالية عادة) */
  private currentAcademicYearId(): number {
    const section = this.sections().find((s) => s.id === this.selectedSectionId());
    return section?.academic_year_id ?? 0;
  }
}
