import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Student, StudentStatus } from '../models/academic.model';
import { Paginated } from '../models/pagination.model';

export interface StudentFilters {
  search?: string;
  section_id?: number;
  grade_level_id?: number;
  status?: StudentStatus;
  page?: number;
  per_page?: number;
}

export interface StudentPayload {
  name: string;
  email: string;
  phone?: string;
  password?: string;
  student_number: string;
  section_id?: number | null;
  gender: 'male' | 'female';
  birth_date?: string;
  national_id?: string;
  address?: string;
  enrollment_date?: string;
  status?: StudentStatus;
  is_active?: boolean;
  guardian?: {
    name: string;
    phone: string;
    relation?: string;
    job?: string;
  };
}

@Injectable({ providedIn: 'root' })
export class StudentService {
  private readonly apiUrl = `${environment.apiUrl}/students`;

  constructor(private http: HttpClient) {}

  list(filters: StudentFilters = {}): Observable<Paginated<Student>> {
    let params = new HttpParams();
    Object.entries(filters).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        params = params.set(key, String(value));
      }
    });
    return this.http.get<Paginated<Student>>(this.apiUrl, { params });
  }

  get(id: number): Observable<{ data: Student }> {
    return this.http.get<{ data: Student }>(`${this.apiUrl}/${id}`);
  }

  create(payload: StudentPayload): Observable<{ data: Student; message: string }> {
    return this.http.post<{ data: Student; message: string }>(this.apiUrl, payload);
  }

  update(id: number, payload: Partial<StudentPayload>): Observable<{ data: Student; message: string }> {
    return this.http.put<{ data: Student; message: string }>(`${this.apiUrl}/${id}`, payload);
  }

  delete(id: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(`${this.apiUrl}/${id}`);
  }
}
