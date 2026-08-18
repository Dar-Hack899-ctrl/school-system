import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { SectionService } from '../../../core/services/section.service';
import { SubjectService } from '../../../core/services/subject.service';
import { SemesterService } from '../../../core/services/semester.service';
import { ExamTypeService } from '../../../core/services/exam-type.service';
import { GradeService } from '../../../core/services/grade.service';
import { Section, Semester, Subject } from '../../../core/models/academic.model';
import { ExamType, GradeEntryRow } from '../../../core/models/attendance-grade.model';
import { NotificationService } from '../../../shared/services/notification.service';

/**
 * رصد درجات فصل كامل في مادة ونوع تقييم معيّنين بطلب واحد. تُفتح الشاشة معبأة
 * مسبقاً بأي درجات مُدخلة سابقاً لنفس الاختيار، فيمكن التصحيح دون خوف من التكرار
 * (الباك إند يستخدم updateOrCreate على مستوى الطالب/المادة/الفصل الدراسي/نوع التقييم).
 */
@Component({
  selector: 'app-grade-entry',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './grade-entry.component.html',
  styleUrl: './grade-entry.component.css',
})
export class GradeEntryComponent implements OnInit {
  readonly sections = signal<Section[]>([]);
  readonly subjects = signal<Subject[]>([]);
  readonly semesters = signal<Semester[]>([]);
  readonly examTypes = signal<ExamType[]>([]);

  readonly selectedSectionId = signal<number | null>(null);
  readonly selectedSubjectId = signal<number | null>(null);
  readonly selectedSemesterId = signal<number | null>(null);
  readonly selectedExamTypeId = signal<number | null>(null);
  readonly maxScore = signal<number>(100);

  readonly rows = signal<GradeEntryRow[]>([]);
  readonly loading = signal(false);
  readonly saving = signal(false);

  constructor(
    private sectionService: SectionService,
    private subjectService: SubjectService,
    private semesterService: SemesterService,
    private examTypeService: ExamTypeService,
    private gradeService: GradeService,
    private notify: NotificationService,
  ) {}

  ngOnInit(): void {
    this.sectionService.list().subscribe((res) => {
      this.sections.set(res.data);
      if (res.data.length > 0) this.selectedSectionId.set(res.data[0].id);
    });
    this.subjectService.list({ per_page: 100 }).subscribe((res) => {
      this.subjects.set(res.data);
      if (res.data.length > 0) this.selectedSubjectId.set(res.data[0].id);
    });
    this.semesterService.list().subscribe((res) => {
      this.semesters.set(res.data);
      const current = res.data.find((s) => s.is_current);
      this.selectedSemesterId.set(current?.id ?? res.data[0]?.id ?? null);
    });
    this.examTypeService.list().subscribe((res) => {
      this.examTypes.set(res.data);
      if (res.data.length > 0) this.selectedExamTypeId.set(res.data[0].id);
    });
  }

  canLoad(): boolean {
    return !!(this.selectedSectionId() && this.selectedSubjectId() && this.selectedSemesterId() && this.selectedExamTypeId());
  }

  loadGrades(): void {
    if (!this.canLoad()) return;

    this.loading.set(true);
    this.gradeService
      .forSectionSubject(this.selectedSectionId()!, this.selectedSubjectId()!, this.selectedSemesterId()!, this.selectedExamTypeId()!)
      .subscribe({
        next: (res) => {
          this.rows.set(res.data);
          // إن كانت هناك درجات مُدخلة سابقاً، استخدم أعلى درجة عظمى مسجَّلة لهم كقيمة افتراضية
          const existingMax = res.data.find((r) => r.max_score)?.max_score;
          if (existingMax) this.maxScore.set(existingMax);
          this.loading.set(false);
        },
        error: () => {
          this.notify.error('تعذّر تحميل كشف الدرجات');
          this.loading.set(false);
        },
      });
  }

  updateScore(studentId: number, value: string): void {
    const score = value === '' ? null : Number(value);
    this.rows.update((list) => list.map((r) => (r.student_id === studentId ? { ...r, score } : r)));
  }

  save(): void {
    if (!this.canLoad()) return;

    const scores = this.rows()
      .filter((r) => r.score !== null && r.score !== undefined)
      .map((r) => ({ student_id: r.student_id, score: r.score! }));

    if (scores.length === 0) {
      this.notify.error('أدخل درجة طالب واحد على الأقل قبل الحفظ');
      return;
    }

    this.saving.set(true);
    this.gradeService
      .bulkStore({
        section_id: this.selectedSectionId()!,
        subject_id: this.selectedSubjectId()!,
        semester_id: this.selectedSemesterId()!,
        exam_type_id: this.selectedExamTypeId()!,
        max_score: this.maxScore(),
        scores,
      })
      .subscribe({
        next: (res) => {
          this.notify.success(res.message);
          this.saving.set(false);
        },
        error: (err) => {
          this.saving.set(false);
          this.notify.error(err.error?.message ?? 'تعذّر حفظ الدرجات');
        },
      });
  }
}
