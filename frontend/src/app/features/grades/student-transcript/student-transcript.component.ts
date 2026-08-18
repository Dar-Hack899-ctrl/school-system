import { Component, OnInit, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { StudentService } from '../../../core/services/student.service';
import { SemesterService } from '../../../core/services/semester.service';
import { GradeService } from '../../../core/services/grade.service';
import { Semester, Student } from '../../../core/models/academic.model';
import { StudentTranscript } from '../../../core/models/attendance-grade.model';
import { NotificationService } from '../../../shared/services/notification.service';
import { debounceTime, Subject as RxSubject } from 'rxjs';

/** كشف درجات طالب كامل لفصل دراسي: كل مادة بتفاصيل تقييماتها + النسبة النهائية + المعدل العام، جاهز للطباعة */
@Component({
  selector: 'app-student-transcript',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './student-transcript.component.html',
  styleUrl: './student-transcript.component.css',
})
export class StudentTranscriptComponent implements OnInit {
  readonly semesters = signal<Semester[]>([]);
  readonly selectedSemesterId = signal<number | null>(null);

  readonly searchTerm = signal('');
  readonly searchResults = signal<Student[]>([]);
  readonly selectedStudent = signal<Student | null>(null);
  readonly transcript = signal<StudentTranscript | null>(null);
  readonly loading = signal(false);

  private readonly searchInput$ = new RxSubject<string>();

  constructor(
    private studentService: StudentService,
    private semesterService: SemesterService,
    private gradeService: GradeService,
    private notify: NotificationService,
  ) {
    this.searchInput$.pipe(debounceTime(350)).subscribe((term) => this.runSearch(term));
  }

  ngOnInit(): void {
    this.semesterService.list().subscribe((res) => {
      this.semesters.set(res.data);
      const current = res.data.find((s) => s.is_current);
      this.selectedSemesterId.set(current?.id ?? res.data[0]?.id ?? null);
    });
  }

  onSearchChange(value: string): void {
    this.searchTerm.set(value);
    this.searchInput$.next(value);
  }

  private runSearch(term: string): void {
    if (!term.trim()) {
      this.searchResults.set([]);
      return;
    }
    this.studentService.list({ search: term, per_page: 8 }).subscribe((res) => this.searchResults.set(res.data));
  }

  selectStudent(student: Student): void {
    this.selectedStudent.set(student);
    this.searchResults.set([]);
    this.searchTerm.set(student.user.name);
    this.loadTranscript();
  }

  onSemesterChange(value: string): void {
    this.selectedSemesterId.set(value ? Number(value) : null);
    this.loadTranscript();
  }

  loadTranscript(): void {
    const student = this.selectedStudent();
    const semesterId = this.selectedSemesterId();
    if (!student || !semesterId) return;

    this.loading.set(true);
    this.gradeService.studentTranscript(student.id, semesterId).subscribe({
      next: (res) => {
        this.transcript.set(res.data);
        this.loading.set(false);
      },
      error: () => {
        this.notify.error('تعذّر تحميل كشف الدرجات');
        this.loading.set(false);
      },
    });
  }

  print(): void {
    window.print();
  }

  gradeClass(percentage: number | null): string {
    if (percentage === null) return 'badge-muted';
    if (percentage >= 85) return 'badge-success';
    if (percentage >= 60) return 'badge-warning';
    return 'badge-danger';
  }
}
