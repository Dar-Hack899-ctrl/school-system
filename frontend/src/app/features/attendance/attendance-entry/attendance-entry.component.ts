import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { SectionService } from '../../../core/services/section.service';
import { AttendanceService } from '../../../core/services/attendance.service';
import { Section } from '../../../core/models/academic.model';
import { AttendanceRecord, AttendanceStatus } from '../../../core/models/attendance-grade.model';
import { NotificationService } from '../../../shared/services/notification.service';

const STATUS_OPTIONS: { value: AttendanceStatus; label: string; icon: string }[] = [
  { value: 'present', label: 'حاضر', icon: '✅' },
  { value: 'absent', label: 'غائب', icon: '❌' },
  { value: 'late', label: 'متأخر', icon: '⏰' },
  { value: 'excused', label: 'غياب بعذر', icon: '📄' },
];

/**
 * تسجيل حضور فصل كامل ليوم معيّن بطلب واحد. تُفتح الشاشة معبأة مسبقاً دائماً
 * (حتى لو لم يُسجَّل أحد بعد لهذا اليوم) فتظهر كل أسماء الطلاب جاهزة للتعليم عليها،
 * وتُحدَّث السجلات الموجودة تلقائياً لو أُعيد فتح نفس اليوم لاحقاً للتصحيح.
 */
@Component({
  selector: 'app-attendance-entry',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './attendance-entry.component.html',
  styleUrl: './attendance-entry.component.css',
})
export class AttendanceEntryComponent implements OnInit {
  readonly sections = signal<Section[]>([]);
  readonly selectedSectionId = signal<number | null>(null);
  readonly selectedDate = signal<string>(this.today());
  readonly records = signal<AttendanceRecord[]>([]);
  readonly loading = signal(false);
  readonly saving = signal(false);

  readonly statusOptions = STATUS_OPTIONS;

  get presentCount(): number {
    return this.records().filter((r) => r.status === 'present' || r.status === 'late').length;
  }

  get absentCount(): number {
    return this.records().filter((r) => r.status === 'absent').length;
  }

  get unmarkedCount(): number {
    return this.records().filter((r) => !r.status).length;
  }

  constructor(
    private sectionService: SectionService,
    private attendanceService: AttendanceService,
    private notify: NotificationService,
  ) {}

  ngOnInit(): void {
    this.sectionService.list().subscribe((res) => {
      this.sections.set(res.data);
      if (res.data.length > 0) {
        this.selectedSectionId.set(res.data[0].id);
        this.loadRecords();
      }
    });
  }

  onSectionChange(value: string): void {
    this.selectedSectionId.set(value ? Number(value) : null);
    this.loadRecords();
  }

  onDateChange(value: string): void {
    this.selectedDate.set(value);
    this.loadRecords();
  }

  loadRecords(): void {
    const sectionId = this.selectedSectionId();
    if (!sectionId || !this.selectedDate()) return;

    this.loading.set(true);
    this.attendanceService.forSectionAndDate(sectionId, this.selectedDate()).subscribe({
      next: (res) => {
        this.records.set(res.data);
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل قائمة الطلاب');
        this.loading.set(false);
      },
    });
  }

  setStatus(studentId: number, status: AttendanceStatus): void {
    this.records.update((list) =>
      list.map((r) => (r.student_id === studentId ? { ...r, status } : r)),
    );
  }

  markAllPresent(): void {
    this.records.update((list) => list.map((r) => ({ ...r, status: 'present' as AttendanceStatus })));
  }

  save(): void {
    const sectionId = this.selectedSectionId();
    if (!sectionId) return;

    const toSave = this.records().filter((r) => r.status);
    if (toSave.length === 0) {
      this.notify.error('حدِّد حالة حضور طالب واحد على الأقل قبل الحفظ');
      return;
    }

    this.saving.set(true);
    this.attendanceService
      .markBulk({
        section_id: sectionId,
        date: this.selectedDate(),
        records: toSave.map((r) => ({ student_id: r.student_id, status: r.status!, notes: r.notes ?? undefined })),
      })
      .subscribe({
        next: (res) => {
          this.notify.success(res.message);
          this.saving.set(false);
        },
        error: (err) => {
          this.saving.set(false);
          this.notify.error(err.error?.message ?? 'تعذّر حفظ الحضور');
        },
      });
  }

  private today(): string {
    return new Date().toISOString().slice(0, 10);
  }
}
