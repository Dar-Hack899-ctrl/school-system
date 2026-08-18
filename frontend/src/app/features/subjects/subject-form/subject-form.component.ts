import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { SubjectService } from '../../../core/services/subject.service';
import { NotificationService } from '../../../shared/services/notification.service';

/** ألوان مقترحة سريعة لتمييز المادة بصرياً في الجداول والشارات */
const SUGGESTED_COLORS = ['#2563eb', '#7c3aed', '#dc2626', '#16a34a', '#0891b2', '#ca8a04', '#db2777', '#334155'];

@Component({
  selector: 'app-subject-form',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, RouterLink],
  templateUrl: './subject-form.component.html',
  styleUrl: './subject-form.component.css',
})
export class SubjectFormComponent implements OnInit {
  readonly colors = SUGGESTED_COLORS;
  readonly loading = signal(false);
  readonly saving = signal(false);
  readonly isEditMode = signal(false);
  private subjectId: number | null = null;

  readonly form = this.fb.group({
    name: ['', [Validators.required, Validators.maxLength(255)]],
    code: ['', [Validators.required, Validators.maxLength(20)]],
    color: [SUGGESTED_COLORS[0]],
    is_active: [true],
  });

  constructor(
    private fb: FormBuilder,
    private subjectService: SubjectService,
    private notify: NotificationService,
    private router: Router,
    private route: ActivatedRoute,
  ) {}

  ngOnInit(): void {
    const idParam = this.route.snapshot.paramMap.get('id');
    if (idParam) {
      this.isEditMode.set(true);
      this.subjectId = Number(idParam);
      this.loadSubject(this.subjectId);
    }
  }

  private loadSubject(id: number): void {
    this.loading.set(true);
    this.subjectService.get(id).subscribe({
      next: (res) => {
        this.form.patchValue(res.data);
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل بيانات المادة');
        this.loading.set(false);
      },
    });
  }

  pickColor(color: string): void {
    this.form.patchValue({ color });
  }

  submit(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    this.saving.set(true);
    const raw = this.form.getRawValue();
    const payload = {
      name: raw.name ?? undefined,
      code: raw.code ?? undefined,
      color: raw.color ?? undefined,
      is_active: raw.is_active ?? undefined,
    };

    const request$ = this.isEditMode()
      ? this.subjectService.update(this.subjectId!, payload)
      : this.subjectService.create(payload);

    request$.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.router.navigateByUrl('/subjects');
      },
      error: (err) => {
        this.saving.set(false);
        this.notify.error(err.error?.message ?? 'حدث خطأ أثناء الحفظ');
      },
    });
  }
}
