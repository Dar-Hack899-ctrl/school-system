import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import {
  ClassScheduleEntry,
  GenerateTimetableResult,
  SectionTimetable,
  TeacherTimetable,
} from '../models/timetable.model';

export interface GenerateTimetablePayload {
  academic_year_id: number;
  regenerate?: boolean;
  section_ids?: number[];
}

export interface CreateEntryPayload {
  academic_year_id: number;
  section_id: number;
  subject_id: number;
  teacher_id: number;
  time_slot_id: number;
  day_of_week: number;
}

export interface UpdateEntryPayload {
  teacher_id?: number;
  time_slot_id?: number;
  day_of_week?: number;
  is_locked?: boolean;
}

@Injectable({ providedIn: 'root' })
export class TimetableService {
  private readonly apiUrl = `${environment.apiUrl}/timetable`;

  constructor(private http: HttpClient) {}

  generate(payload: GenerateTimetablePayload): Observable<GenerateTimetableResult> {
    return this.http.post<GenerateTimetableResult>(`${this.apiUrl}/generate`, payload);
  }

  sectionTimetable(sectionId: number, academicYearId?: number): Observable<{ data: SectionTimetable }> {
    let params = new HttpParams();
    if (academicYearId) {
      params = params.set('academic_year_id', String(academicYearId));
    }
    return this.http.get<{ data: SectionTimetable }>(`${this.apiUrl}/sections/${sectionId}`, { params });
  }

  teacherTimetable(teacherId: number, academicYearId?: number): Observable<{ data: TeacherTimetable }> {
    let params = new HttpParams();
    if (academicYearId) {
      params = params.set('academic_year_id', String(academicYearId));
    }
    return this.http.get<{ data: TeacherTimetable }>(`${this.apiUrl}/teachers/${teacherId}`, { params });
  }

  createEntry(payload: CreateEntryPayload): Observable<{ data: ClassScheduleEntry; message: string }> {
    return this.http.post<{ data: ClassScheduleEntry; message: string }>(`${this.apiUrl}/entries`, payload);
  }

  updateEntry(id: number, payload: UpdateEntryPayload): Observable<{ data: ClassScheduleEntry; message: string }> {
    return this.http.put<{ data: ClassScheduleEntry; message: string }>(`${this.apiUrl}/entries/${id}`, payload);
  }

  deleteEntry(id: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(`${this.apiUrl}/entries/${id}`);
  }

  unlockEntry(id: number): Observable<{ message: string }> {
    return this.http.post<{ message: string }>(`${this.apiUrl}/entries/${id}/unlock`, {});
  }
}
