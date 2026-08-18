import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Subject } from '../models/academic.model';
import { Paginated } from '../models/pagination.model';

export interface SubjectFilters {
  search?: string;
  is_active?: boolean;
  page?: number;
  per_page?: number;
}

@Injectable({ providedIn: 'root' })
export class SubjectService {
  private readonly apiUrl = `${environment.apiUrl}/subjects`;

  constructor(private http: HttpClient) {}

  list(filters: SubjectFilters = {}): Observable<Paginated<Subject>> {
    let params = new HttpParams();
    Object.entries(filters).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        params = params.set(key, String(value));
      }
    });
    return this.http.get<Paginated<Subject>>(this.apiUrl, { params });
  }

  get(id: number): Observable<{ data: Subject }> {
    return this.http.get<{ data: Subject }>(`${this.apiUrl}/${id}`);
  }

  create(payload: Partial<Subject>): Observable<{ data: Subject; message: string }> {
    return this.http.post<{ data: Subject; message: string }>(this.apiUrl, payload);
  }

  update(id: number, payload: Partial<Subject>): Observable<{ data: Subject; message: string }> {
    return this.http.put<{ data: Subject; message: string }>(`${this.apiUrl}/${id}`, payload);
  }

  delete(id: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(`${this.apiUrl}/${id}`);
  }
}
