import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { SectionService } from '../../../core/services/section.service';
import { AttendanceService, SectionAttendanceReportRow } from '../../../core/services/attendance.service';
import { Section } from '../../../core/models/academic.model';
import { NotificationService } from '../../../shared/services/notification.service';

/** تقرير نسبة حضور كل طلاب فصل معيّن خلال فترة، مرتَّب من الأقل حضوراً (لتسهيل رصد المتغيبين كثيراً) */
@Component({
  selector: 'app-attendance-report',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './attendance-report.component.html',
  styleUrl: './attendance-report.component.css',
})
export class AttendanceReportComponent implements OnInit {
  readonly sections = signal<Section[]>([]);
  readonly selectedSectionId = signal<number | null>(null);
  readonly from = signal<string>('');
  readonly to = signal<string>(this.today());
  readonly rows = signal<SectionAttendanceReportRow[]>([]);
  readonly loading = signal(false);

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
        this.fetch();
      }
    });
  }

  onSectionChange(value: string): void {
    this.selectedSectionId.set(value ? Number(value) : null);
    this.fetch();
  }

  onDateChange(): void {
    this.fetch();
  }

  fetch(): void {
    const sectionId = this.selectedSectionId();
    if (!sectionId) return;

    this.loading.set(true);
    this.attendanceService.sectionReport(sectionId, this.from() || undefined, this.to() || undefined).subscribe({
      next: (res) => {
        this.rows.set(res.data);
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل تقرير الحضور');
        this.loading.set(false);
      },
    });
  }

  rateClass(rate: number): string {
    if (rate >= 90) return 'badge-success';
    if (rate >= 75) return 'badge-warning';
    return 'badge-danger';
  }

  private today(): string {
    return new Date().toISOString().slice(0, 10);
  }
}
