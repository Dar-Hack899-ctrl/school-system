import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Section, Student } from '../models/academic.model';
import { SimpleCollection } from '../models/pagination.model';

export interface SectionFilters {
  grade_level_id?: number;
  academic_year_id?: number;
}

export interface SectionPayload {
  grade_level_id: number;
  academic_year_id: number;
  name: string;
  capacity?: number;
  homeroom_teacher_id?: number | null;
}

@Injectable({ providedIn: 'root' })
export class SectionService {
  private readonly apiUrl = `${environment.apiUrl}/sections`;

  constructor(private http: HttpClient) {}

  list(filters: SectionFilters = {}): Observable<SimpleCollection<Section>> {
    let params = new HttpParams();
    Object.entries(filters).forEach(([key, value]) => {
      if (value !== undefined && value !== null) {
        params = params.set(key, String(value));
      }
    });
    return this.http.get<SimpleCollection<Section>>(this.apiUrl, { params });
  }

  get(id: number): Observable<{ data: Section }> {
    return this.http.get<{ data: Section }>(`${this.apiUrl}/${id}`);
  }

  create(payload: SectionPayload): Observable<{ data: Section; message: string }> {
    return this.http.post<{ data: Section; message: string }>(this.apiUrl, payload);
  }

  update(id: number, payload: Partial<SectionPayload>): Observable<{ data: Section; message: string }> {
    return this.http.put<{ data: Section; message: string }>(`${this.apiUrl}/${id}`, payload);
  }

  delete(id: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(`${this.apiUrl}/${id}`);
  }

  students(id: number): Observable<SimpleCollection<Student>> {
    return this.http.get<SimpleCollection<Student>>(`${this.apiUrl}/${id}/students`);
  }

  assignStudents(id: number, studentIds: number[]): Observable<{ message: string; assigned_count: number }> {
    return this.http.post<{ message: string; assigned_count: number }>(`${this.apiUrl}/${id}/assign-students`, {
      student_ids: studentIds,
    });
  }
}
