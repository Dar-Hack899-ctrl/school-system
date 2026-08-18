import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { AcademicYear } from '../models/academic.model';
import { SimpleCollection } from '../models/pagination.model';

@Injectable({ providedIn: 'root' })
export class AcademicYearService {
  private readonly apiUrl = `${environment.apiUrl}/academic-years`;

  constructor(private http: HttpClient) {}

  list(): Observable<SimpleCollection<AcademicYear>> {
    return this.http.get<SimpleCollection<AcademicYear>>(this.apiUrl);
  }
}
