import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { GradeLevel } from '../models/academic.model';
import { SimpleCollection } from '../models/pagination.model';

@Injectable({ providedIn: 'root' })
export class GradeLevelService {
  private readonly apiUrl = `${environment.apiUrl}/grade-levels`;

  constructor(private http: HttpClient) {}

  list(stage?: string): Observable<SimpleCollection<GradeLevel>> {
    const params: Record<string, string> = stage ? { stage } : {};
    return this.http.get<SimpleCollection<GradeLevel>>(this.apiUrl, { params });
  }

  get(id: number): Observable<{ data: GradeLevel }> {
    return this.http.get<{ data: GradeLevel }>(`${this.apiUrl}/${id}`);
  }

  syncSubjects(id: number, subjects: { subject_id: number; weekly_periods: number }[]): Observable<{ data: GradeLevel; message: string }> {
    return this.http.put<{ data: GradeLevel; message: string }>(`${this.apiUrl}/${id}/subjects`, { subjects });
  }
}
