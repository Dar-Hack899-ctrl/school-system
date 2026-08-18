import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute } from '@angular/router';
import { TimetableService } from '../../../core/services/timetable.service';
import { TeacherService } from '../../../core/services/teacher.service';
import { Teacher } from '../../../core/models/academic.model';
import { TeacherTimetable } from '../../../core/models/timetable.model';
import { NotificationService } from '../../../shared/services/notification.service';
import { TimetableGridComponent } from '../../../shared/components/timetable-grid/timetable-grid.component';

/** عرض جدول معلم معيّن كشبكة أسبوعية للقراءة فقط، مع إجمالي العبء الأسبوعي الحالي */
@Component({
  selector: 'app-teacher-timetable',
  standalone: true,
  imports: [CommonModule, FormsModule, TimetableGridComponent],
  templateUrl: './teacher-timetable.component.html',
  styleUrl: './teacher-timetable.component.css',
})
export class TeacherTimetableComponent implements OnInit {
  readonly teachers = signal<Teacher[]>([]);
  readonly selectedTeacherId = signal<number | null>(null);
  readonly timetable = signal<TeacherTimetable | null>(null);
  readonly loading = signal(false);

  constructor(
    private timetableService: TimetableService,
    private teacherService: TeacherService,
    private notify: NotificationService,
    private route: ActivatedRoute,
  ) {}

  ngOnInit(): void {
    this.teacherService.list({ per_page: 200 }).subscribe((res) => {
      this.teachers.set(res.data);

      const idParam = this.route.snapshot.paramMap.get('id');
      const initialId = idParam ? Number(idParam) : res.data[0]?.id ?? null;
      if (initialId) {
        this.selectedTeacherId.set(initialId);
        this.loadTimetable();
      }
    });
  }

  onTeacherChange(value: string): void {
    this.selectedTeacherId.set(value ? Number(value) : null);
    this.loadTimetable();
  }

  loadTimetable(): void {
    const id = this.selectedTeacherId();
    if (!id) return;

    this.loading.set(true);
    this.timetableService.teacherTimetable(id).subscribe({
      next: (res) => {
        this.timetable.set(res.data);
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل جدول المعلم');
        this.loading.set(false);
      },
    });
  }
}
