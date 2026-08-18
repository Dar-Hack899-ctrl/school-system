import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ExamType } from '../models/attendance-grade.model';

@Injectable({ providedIn: 'root' })
export class ExamTypeService {
  private readonly apiUrl = `${environment.apiUrl}/exam-types`;

  constructor(private http: HttpClient) {}

  list(): Observable<{ data: ExamType[] }> {
    return this.http.get<{ data: ExamType[] }>(this.apiUrl);
  }

  create(payload: { name: string; weight_percent: number }): Observable<{ data: ExamType; message: string }> {
    return this.http.post<{ data: ExamType; message: string }>(this.apiUrl, payload);
  }

  update(id: number, payload: { name: string; weight_percent: number }): Observable<{ data: ExamType; message: string }> {
    return this.http.put<{ data: ExamType; message: string }>(`${this.apiUrl}/${id}`, payload);
  }

  delete(id: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(`${this.apiUrl}/${id}`);
  }
}
