import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { StudentService } from '../../../core/services/student.service';
import { SectionService } from '../../../core/services/section.service';
import { GradeLevelService } from '../../../core/services/grade-level.service';
import { Section, GradeLevel } from '../../../core/models/academic.model';
import { NotificationService } from '../../../shared/services/notification.service';

@Component({
  selector: 'app-student-form',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, RouterLink],
  templateUrl: './student-form.component.html',
  styleUrl: './student-form.component.css',
})
export class StudentFormComponent implements OnInit {
  readonly gradeLevels = signal<GradeLevel[]>([]);
  readonly sections = signal<Section[]>([]);
  readonly loading = signal(false);
  readonly saving = signal(false);
  readonly isEditMode = signal(false);
  /** إظهار حقول ولي الأمر فقط عند الإضافة (لا تُدار من هنا لاحقاً عند التعديل، بل من شاشة ولي الأمر) */
  readonly showGuardianFields = signal(true);
  private studentId: number | null = null;

  readonly form = this.fb.group({
    name: ['', [Validators.required, Validators.maxLength(255)]],
    email: ['', [Validators.required, Validators.email]],
    phone: [''],
    password: [''],

    student_number: ['', [Validators.required, Validators.maxLength(50)]],
    grade_level_id: [null as number | null], // حقل مساعد فقط لفلترة قائمة الفصول، لا يُرسل للـ API
    section_id: [null as number | null],
    gender: ['male' as 'male' | 'female', Validators.required],
    birth_date: [''],
    national_id: [''],
    address: [''],
    enrollment_date: [''],
    status: ['active' as 'active' | 'transferred' | 'graduated' | 'suspended'],
    is_active: [true],

    guardian_name: [''],
    guardian_phone: [''],
    guardian_relation: [''],
    guardian_job: [''],
  });

  constructor(
    private fb: FormBuilder,
    private studentService: StudentService,
    private sectionService: SectionService,
    private gradeLevelService: GradeLevelService,
    private notify: NotificationService,
    private router: Router,
    private route: ActivatedRoute,
  ) {}

  ngOnInit(): void {
    this.gradeLevelService.list().subscribe((res) => this.gradeLevels.set(res.data));

    // عند تغيير الصف الدراسي المختار، أعد تحميل قائمة الفصول (الشعب) الخاصة به فقط
    this.form.controls.grade_level_id.valueChanges.subscribe((gradeLevelId) => {
      this.form.patchValue({ section_id: null }, { emitEvent: false });
      if (gradeLevelId) {
        this.sectionService.list({ grade_level_id: gradeLevelId }).subscribe((res) => this.sections.set(res.data));
      } else {
        this.sections.set([]);
      }
    });

    const idParam = this.route.snapshot.paramMap.get('id');
    if (idParam) {
      this.isEditMode.set(true);
      this.showGuardianFields.set(false); // ولي الأمر يُدار من شاشة مستقلة عند التعديل، لا يُعاد إدخاله هنا
      this.studentId = Number(idParam);
      this.loadStudent(this.studentId);
    }
  }

  private loadStudent(id: number): void {
    this.loading.set(true);
    this.studentService.get(id).subscribe({
      next: (res) => {
        const student = res.data;
        this.form.patchValue({
          name: student.user.name,
          email: student.user.email,
          phone: student.user.phone ?? '',
          student_number: student.student_number,
          grade_level_id: student.section?.grade_level?.id ?? null,
          gender: student.gender,
          birth_date: student.birth_date ?? '',
          national_id: student.national_id ?? '',
          address: student.address ?? '',
          enrollment_date: student.enrollment_date ?? '',
          status: student.status,
          is_active: student.user.is_active,
        });

        // تحميل فصول نفس الصف ثم اختيار الفصل الحالي للطالب بعد وصولها
        if (student.section?.grade_level?.id) {
          this.sectionService.list({ grade_level_id: student.section.grade_level.id }).subscribe((sectionsRes) => {
            this.sections.set(sectionsRes.data);
            this.form.patchValue({ section_id: student.section?.id ?? null }, { emitEvent: false });
          });
        }

        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل بيانات الطالب');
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

    const payload: any = {
      name: raw.name,
      email: raw.email,
      phone: raw.phone || undefined,
      password: raw.password || undefined,
      student_number: raw.student_number,
      section_id: raw.section_id,
      gender: raw.gender,
      birth_date: raw.birth_date || undefined,
      national_id: raw.national_id || undefined,
      address: raw.address || undefined,
      enrollment_date: raw.enrollment_date || undefined,
      status: raw.status,
      is_active: raw.is_active,
    };

    if (!this.isEditMode() && raw.guardian_name && raw.guardian_phone) {
      payload.guardian = {
        name: raw.guardian_name,
        phone: raw.guardian_phone,
        relation: raw.guardian_relation || undefined,
        job: raw.guardian_job || undefined,
      };
    }

    const request$ = this.isEditMode()
      ? this.studentService.update(this.studentId!, payload)
      : this.studentService.create(payload);

    request$.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.router.navigateByUrl('/students');
      },
      error: (err) => {
        this.saving.set(false);
        this.notify.error(err.error?.message ?? 'حدث خطأ أثناء الحفظ');
      },
    });
  }
}
