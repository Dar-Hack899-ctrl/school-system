import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Semester } from '../models/academic.model';
import { SimpleCollection } from '../models/pagination.model';

@Injectable({ providedIn: 'root' })
export class SemesterService {
  private readonly apiUrl = `${environment.apiUrl}/semesters`;

  constructor(private http: HttpClient) {}

  list(): Observable<SimpleCollection<Semester>> {
    return this.http.get<SimpleCollection<Semester>>(this.apiUrl);
  }
}
