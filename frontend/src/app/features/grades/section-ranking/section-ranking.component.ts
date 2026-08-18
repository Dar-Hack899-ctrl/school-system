import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { SectionService } from '../../../core/services/section.service';
import { SemesterService } from '../../../core/services/semester.service';
import { GradeService, SectionRankingRow } from '../../../core/services/grade.service';
import { Section, Semester } from '../../../core/models/academic.model';
import { NotificationService } from '../../../shared/services/notification.service';

/** ترتيب طلاب فصل حسب المعدل العام تنازلياً لفصل دراسي معيّن */
@Component({
  selector: 'app-section-ranking',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './section-ranking.component.html',
  styleUrl: './section-ranking.component.css',
})
export class SectionRankingComponent implements OnInit {
  readonly sections = signal<Section[]>([]);
  readonly semesters = signal<Semester[]>([]);
  readonly selectedSectionId = signal<number | null>(null);
  readonly selectedSemesterId = signal<number | null>(null);
  readonly rows = signal<SectionRankingRow[]>([]);
  readonly loading = signal(false);

  constructor(
    private sectionService: SectionService,
    private semesterService: SemesterService,
    private gradeService: GradeService,
    private notify: NotificationService,
  ) {}

  ngOnInit(): void {
    this.sectionService.list().subscribe((res) => {
      this.sections.set(res.data);
      if (res.data.length > 0) this.selectedSectionId.set(res.data[0].id);
      this.tryFetch();
    });

    this.semesterService.list().subscribe((res) => {
      this.semesters.set(res.data);
      const current = res.data.find((s) => s.is_current);
      this.selectedSemesterId.set(current?.id ?? res.data[0]?.id ?? null);
      this.tryFetch();
    });
  }

  onChange(): void {
    this.tryFetch();
  }

  private tryFetch(): void {
    if (this.selectedSectionId() && this.selectedSemesterId()) {
      this.fetch();
    }
  }

  fetch(): void {
    this.loading.set(true);
    this.gradeService.sectionRanking(this.selectedSectionId()!, this.selectedSemesterId()!).subscribe({
      next: (res) => {
        this.rows.set(res.data);
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل الترتيب');
        this.loading.set(false);
      },
    });
  }

  medalFor(rank: number): string {
    if (rank === 1) return '🥇';
    if (rank === 2) return '🥈';
    if (rank === 3) return '🥉';
    return '';
  }
}
