import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { TimetableService } from '../../../core/services/timetable.service';
import { AcademicYearService } from '../../../core/services/academic-year.service';
import { GradeLevelService } from '../../../core/services/grade-level.service';
import { SectionService } from '../../../core/services/section.service';
import { AcademicYear, GradeLevel, Section } from '../../../core/models/academic.model';
import { GenerateTimetableResult } from '../../../core/models/timetable.model';
import { NotificationService } from '../../../shared/services/notification.service';
import { ConfirmDialogService } from '../../../shared/ui/confirm-dialog/confirm-dialog.service';

/**
 * شاشة توليد الجدول الدراسي تلقائياً لكل الصفوف (أو صفوف محددة فقط).
 * تعرض بعد التوليد تقريراً كاملاً: عدد الحصص التي وُضعت بنجاح، وأي حصص تعذّرت
 * جدولتها مع السبب الدقيق لكل واحدة (مثلاً: مادة بلا معلم كافٍ).
 */
@Component({
  selector: 'app-timetable-generator',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  templateUrl: './timetable-generator.component.html',
  styleUrl: './timetable-generator.component.css',
})
export class TimetableGeneratorComponent implements OnInit {
  readonly academicYears = signal<AcademicYear[]>([]);
  readonly gradeLevels = signal<GradeLevel[]>([]);
  readonly sections = signal<Section[]>([]);

  readonly selectedAcademicYearId = signal<number | null>(null);
  readonly scopeMode = signal<'all' | 'specific'>('all');
  readonly selectedSectionIds = signal<Set<number>>(new Set());
  readonly regenerate = signal(true);

  readonly generating = signal(false);
  readonly result = signal<GenerateTimetableResult | null>(null);

  constructor(
    private timetableService: TimetableService,
    private academicYearService: AcademicYearService,
    private gradeLevelService: GradeLevelService,
    private sectionService: SectionService,
    private notify: NotificationService,
    private confirmDialog: ConfirmDialogService,
  ) {}

  ngOnInit(): void {
    this.academicYearService.list().subscribe((res) => {
      this.academicYears.set(res.data);
      const current = res.data.find((y) => y.is_current);
      if (current) this.selectedAcademicYearId.set(current.id);
    });

    this.gradeLevelService.list().subscribe(() => {
      // لا حاجة لتخزينها هنا بحد ذاتها، لكن نطلبها لضمان جهوزية الفصول تحتها
    });

    this.sectionService.list().subscribe((res) => this.sections.set(res.data));
  }

  toggleSection(sectionId: number): void {
    const current = new Set(this.selectedSectionIds());
    current.has(sectionId) ? current.delete(sectionId) : current.add(sectionId);
    this.selectedSectionIds.set(current);
  }

  async generate(): Promise<void> {
    if (!this.selectedAcademicYearId()) {
      this.notify.error('اختر السنة الدراسية أولاً');
      return;
    }

    if (this.regenerate()) {
      const scopeText = this.scopeMode() === 'all' ? 'كل الفصول' : 'الفصول المحددة';
      const confirmed = await this.confirmDialog.ask(
        `سيتم حذف كل الحصص غير المُثبَّتة يدوياً لـ ${scopeText} وإعادة توزيعها من جديد. هل تريد المتابعة؟`,
      );
      if (!confirmed) return;
    }

    this.generating.set(true);
    this.result.set(null);

    const sectionIds = this.scopeMode() === 'specific' ? Array.from(this.selectedSectionIds()) : undefined;

    this.timetableService
      .generate({
        academic_year_id: this.selectedAcademicYearId()!,
        regenerate: this.regenerate(),
        section_ids: sectionIds && sectionIds.length > 0 ? sectionIds : undefined,
      })
      .subscribe({
        next: (res) => {
          this.result.set(res);
          this.generating.set(false);
          if (res.unplaced.length === 0) {
            this.notify.success(res.message);
          } else {
            this.notify.error(res.message);
          }
        },
        error: (err) => {
          this.generating.set(false);
          this.notify.error(err.error?.message ?? 'حدث خطأ أثناء توليد الجدول');
        },
      });
  }
}
