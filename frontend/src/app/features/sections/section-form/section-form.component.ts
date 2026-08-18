import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { SectionService } from '../../../core/services/section.service';
import { GradeLevelService } from '../../../core/services/grade-level.service';
import { TeacherService } from '../../../core/services/teacher.service';
import { AcademicYearService } from '../../../core/services/academic-year.service';
import { GradeLevel, Teacher, AcademicYear } from '../../../core/models/academic.model';
import { NotificationService } from '../../../shared/services/notification.service';

@Component({
  selector: 'app-section-form',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, RouterLink],
  templateUrl: './section-form.component.html',
  styleUrl: './section-form.component.css',
})
export class SectionFormComponent implements OnInit {
  readonly gradeLevels = signal<GradeLevel[]>([]);
  readonly teachers = signal<Teacher[]>([]);
  readonly academicYears = signal<AcademicYear[]>([]);
  readonly loading = signal(false);
  readonly saving = signal(false);
  readonly isEditMode = signal(false);
  private sectionId: number | null = null;

  readonly form = this.fb.group({
    grade_level_id: [null as number | null, Validators.required],
    academic_year_id: [null as number | null, Validators.required],
    name: ['', [Validators.required, Validators.maxLength(20)]],
    capacity: [30, [Validators.required, Validators.min(1), Validators.max(100)]],
    homeroom_teacher_id: [null as number | null],
  });

  constructor(
    private fb: FormBuilder,
    private sectionService: SectionService,
    private gradeLevelService: GradeLevelService,
    private teacherService: TeacherService,
    private academicYearService: AcademicYearService,
    private notify: NotificationService,
    private router: Router,
    private route: ActivatedRoute,
  ) {}

  ngOnInit(): void {
    this.gradeLevelService.list().subscribe((res) => this.gradeLevels.set(res.data));
    this.teacherService.list({ per_page: 200 }).subscribe((res) => this.teachers.set(res.data));
    this.academicYearService.list().subscribe((res) => {
      this.academicYears.set(res.data);
      // في وضع الإضافة: اختر السنة الدراسية الحالية تلقائياً كقيمة افتراضية مريحة
      if (!this.isEditMode()) {
        const current = res.data.find((y) => y.is_current);
        if (current) this.form.patchValue({ academic_year_id: current.id });
      }
    });

    const idParam = this.route.snapshot.paramMap.get('id');
    if (idParam) {
      this.isEditMode.set(true);
      this.sectionId = Number(idParam);
      this.loadSection(this.sectionId);
    }
  }

  private loadSection(id: number): void {
    this.loading.set(true);
    this.sectionService.get(id).subscribe({
      next: (res) => {
        const section = res.data;
        this.form.patchValue({
          grade_level_id: section.grade_level?.id ?? null,
          academic_year_id: section.academic_year_id,
          name: section.name,
          capacity: section.capacity,
          homeroom_teacher_id: section.homeroom_teacher?.id ?? null,
        });
        // الصف والسنة الدراسية لا يُعدَّلان بعد الإنشاء (تفادياً لتعقيد نقل الطلاب/الجدول تلقائياً)
        this.form.controls.grade_level_id.disable();
        this.form.controls.academic_year_id.disable();
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل بيانات الفصل');
        this.loading.set(false);
      },
    });
  }

  submit(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    this.saving.set(true);
    const raw = this.form.getRawValue();

    const request$ = this.isEditMode()
      ? this.sectionService.update(this.sectionId!, {
          name: raw.name ?? undefined,
          capacity: raw.capacity ?? undefined,
          homeroom_teacher_id: raw.homeroom_teacher_id,
        })
      : this.sectionService.create({
          grade_level_id: raw.grade_level_id!,
          academic_year_id: raw.academic_year_id!,
          name: raw.name!,
          capacity: raw.capacity ?? undefined,
          homeroom_teacher_id: raw.homeroom_teacher_id,
        });

    request$.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.router.navigateByUrl('/sections');
      },
      error: (err) => {
        this.saving.set(false);
        this.notify.error(err.error?.message ?? 'حدث خطأ أثناء الحفظ');
      },
    });
  }
}
