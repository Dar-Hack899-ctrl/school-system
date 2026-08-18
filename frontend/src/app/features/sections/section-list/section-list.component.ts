import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { SectionService } from '../../../core/services/section.service';
import { GradeLevelService } from '../../../core/services/grade-level.service';
import { Section, GradeLevel } from '../../../core/models/academic.model';
import { NotificationService } from '../../../shared/services/notification.service';
import { ConfirmDialogService } from '../../../shared/ui/confirm-dialog/confirm-dialog.service';

@Component({
  selector: 'app-section-list',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  templateUrl: './section-list.component.html',
  styleUrl: './section-list.component.css',
})
export class SectionListComponent implements OnInit {
  readonly sections = signal<Section[]>([]);
  readonly gradeLevels = signal<GradeLevel[]>([]);
  readonly selectedGradeLevelId = signal<number | null>(null);
  readonly loading = signal(false);

  constructor(
    private sectionService: SectionService,
    private gradeLevelService: GradeLevelService,
    private notify: NotificationService,
    private confirmDialog: ConfirmDialogService,
  ) {}

  ngOnInit(): void {
    this.gradeLevelService.list().subscribe((res) => this.gradeLevels.set(res.data));
    this.fetch();
  }

  onGradeLevelFilterChange(value: string): void {
    this.selectedGradeLevelId.set(value ? Number(value) : null);
    this.fetch();
  }

  fetch(): void {
    this.loading.set(true);
    const gradeLevelId = this.selectedGradeLevelId();
    this.sectionService.list(gradeLevelId ? { grade_level_id: gradeLevelId } : {}).subscribe({
      next: (res) => {
        this.sections.set(res.data);
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل قائمة الفصول');
        this.loading.set(false);
      },
    });
  }

  async remove(section: Section): Promise<void> {
    const confirmed = await this.confirmDialog.ask(`هل أنت متأكد من حذف فصل "${section.full_name}"؟`);
    if (!confirmed) return;

    this.sectionService.delete(section.id).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.fetch();
      },
      error: (err) => this.notify.error(err.error?.message ?? 'تعذّر حذف الفصل'),
    });
  }
}
