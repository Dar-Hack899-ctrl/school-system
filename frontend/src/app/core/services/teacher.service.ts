import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Teacher } from '../models/academic.model';
import { Paginated } from '../models/pagination.model';

export interface TeacherFilters {
  search?: string;
  subject_id?: number;
  page?: number;
  per_page?: number;
}

export interface TeacherPayload {
  name: string;
  email: string;
  phone?: string;
  password?: string;
  employee_number: string;
  specialization?: string;
  hire_date?: string;
  max_weekly_periods?: number;
  subject_ids?: number[];
  is_active?: boolean;
}

@Injectable({ providedIn: 'root' })
export class TeacherService {
  private readonly apiUrl = `${environment.apiUrl}/teachers`;

  constructor(private http: HttpClient) {}

  list(filters: TeacherFilters = {}): Observable<Paginated<Teacher>> {
    let params = new HttpParams();
    Object.entries(filters).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        params = params.set(key, String(value));
      }
    });
    return this.http.get<Paginated<Teacher>>(this.apiUrl, { params });
  }

  get(id: number): Observable<{ data: Teacher }> {
    return this.http.get<{ data: Teacher }>(`${this.apiUrl}/${id}`);
  }

  create(payload: TeacherPayload): Observable<{ data: Teacher; message: string }> {
    return this.http.post<{ data: Teacher; message: string }>(this.apiUrl, payload);
  }

  update(id: number, payload: Partial<TeacherPayload>): Observable<{ data: Teacher; message: string }> {
    return this.http.put<{ data: Teacher; message: string }>(`${this.apiUrl}/${id}`, payload);
  }

  delete(id: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(`${this.apiUrl}/${id}`);
  }
}
