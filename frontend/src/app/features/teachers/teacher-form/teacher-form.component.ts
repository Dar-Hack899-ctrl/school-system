import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { TeacherService } from '../../../core/services/teacher.service';
import { SubjectService } from '../../../core/services/subject.service';
import { Subject } from '../../../core/models/academic.model';
import { NotificationService } from '../../../shared/services/notification.service';

@Component({
  selector: 'app-teacher-form',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, RouterLink],
  templateUrl: './teacher-form.component.html',
  styleUrl: './teacher-form.component.css',
})
export class TeacherFormComponent implements OnInit {
  readonly allSubjects = signal<Subject[]>([]);
  readonly selectedSubjectIds = signal<Set<number>>(new Set());
  readonly loading = signal(false);
  readonly saving = signal(false);
  readonly isEditMode = signal(false);
  private teacherId: number | null = null;

  readonly form = this.fb.group({
    name: ['', [Validators.required, Validators.maxLength(255)]],
    email: ['', [Validators.required, Validators.email]],
    phone: [''],
    password: [''], // اختياري: يُترك فارغاً عند التعديل، أو تُولَّد كلمة مرور عشوائية عند الإضافة إن تُرك فارغاً
    employee_number: ['', [Validators.required, Validators.maxLength(50)]],
    specialization: [''],
    hire_date: [''],
    max_weekly_periods: [24, [Validators.required, Validators.min(1), Validators.max(40)]],
    is_active: [true],
  });

  constructor(
    private fb: FormBuilder,
    private teacherService: TeacherService,
    private subjectService: SubjectService,
    private notify: NotificationService,
    private router: Router,
    private route: ActivatedRoute,
  ) {}

  ngOnInit(): void {
    this.subjectService.list({ per_page: 100 }).subscribe((res) => this.allSubjects.set(res.data));

    const idParam = this.route.snapshot.paramMap.get('id');
    if (idParam) {
      this.isEditMode.set(true);
      this.teacherId = Number(idParam);
      this.loadTeacher(this.teacherId);
    }
  }

  private loadTeacher(id: number): void {
    this.loading.set(true);
    this.teacherService.get(id).subscribe({
      next: (res) => {
        const teacher = res.data;
        this.form.patchValue({
          name: teacher.user.name,
          email: teacher.user.email,
          phone: teacher.user.phone ?? '',
          employee_number: teacher.employee_number,
          specialization: teacher.specialization ?? '',
          hire_date: teacher.hire_date ?? '',
          max_weekly_periods: teacher.max_weekly_periods,
          is_active: teacher.user.is_active,
        });
        this.selectedSubjectIds.set(new Set((teacher.subjects ?? []).map((s) => s.id)));
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل بيانات المعلم');
        this.loading.set(false);
      },
    });
  }

  toggleSubject(subjectId: number): void {
    const current = new Set(this.selectedSubjectIds());
    current.has(subjectId) ? current.delete(subjectId) : current.add(subjectId);
    this.selectedSubjectIds.set(current);
  }

  submit(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    this.saving.set(true);
    const raw = this.form.getRawValue();
    const subjectIds = Array.from(this.selectedSubjectIds());

    const request$ = this.isEditMode()
      ? this.teacherService.update(this.teacherId!, {
          name: raw.name ?? undefined,
          email: raw.email ?? undefined,
          phone: raw.phone ?? undefined,
          password: raw.password || undefined, // لا تُرسل كلمة مرور فارغة
          employee_number: raw.employee_number ?? undefined,
          specialization: raw.specialization ?? undefined,
          hire_date: raw.hire_date ?? undefined,
          max_weekly_periods: raw.max_weekly_periods ?? undefined,
          is_active: raw.is_active ?? undefined,
          subject_ids: subjectIds,
        })
      : this.teacherService.create({
          name: raw.name!,
          email: raw.email!,
          phone: raw.phone ?? undefined,
          password: raw.password || undefined,
          employee_number: raw.employee_number!,
          specialization: raw.specialization ?? undefined,
          hire_date: raw.hire_date ?? undefined,
          max_weekly_periods: raw.max_weekly_periods ?? undefined,
          subject_ids: subjectIds,
        });

    request$.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.router.navigateByUrl('/teachers');
      },
      error: (err) => {
        this.saving.set(false);
        this.notify.error(err.error?.message ?? 'حدث خطأ أثناء الحفظ');
      },
    });
  }
}
