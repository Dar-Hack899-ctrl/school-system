import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { GradeEntryRow, StudentTranscript } from '../models/attendance-grade.model';

export interface BulkStoreGradesPayload {
  section_id: number;
  subject_id: number;
  semester_id: number;
  exam_type_id: number;
  max_score: number;
  scores: { student_id: number; score: number }[];
}

export interface SectionRankingRow {
  student_id: number;
  student_number: string;
  student_name: string;
  overall_average: number;
  rank: number;
}

@Injectable({ providedIn: 'root' })
export class GradeService {
  private readonly apiUrl = `${environment.apiUrl}/grades`;

  constructor(private http: HttpClient) {}

  forSectionSubject(
    sectionId: number,
    subjectId: number,
    semesterId: number,
    examTypeId: number,
  ): Observable<{ data: GradeEntryRow[] }> {
    return this.http.get<{ data: GradeEntryRow[] }>(this.apiUrl, {
      params: {
        section_id: String(sectionId),
        subject_id: String(subjectId),
        semester_id: String(semesterId),
        exam_type_id: String(examTypeId),
      },
    });
  }

  bulkStore(payload: BulkStoreGradesPayload): Observable<{ message: string; saved_count: number }> {
    return this.http.post<{ message: string; saved_count: number }>(`${this.apiUrl}/bulk`, payload);
  }

  studentTranscript(studentId: number, semesterId: number): Observable<{ data: StudentTranscript }> {
    return this.http.get<{ data: StudentTranscript }>(`${this.apiUrl}/students/${studentId}/transcript`, {
      params: { semester_id: String(semesterId) },
    });
  }

  sectionRanking(sectionId: number, semesterId: number): Observable<{ data: SectionRankingRow[] }> {
    return this.http.get<{ data: SectionRankingRow[] }>(`${this.apiUrl}/sections/${sectionId}/ranking`, {
      params: { semester_id: String(semesterId) },
    });
  }
}
