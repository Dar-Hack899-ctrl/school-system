import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { TimeSlot } from '../models/timetable.model';
import { SimpleCollection } from '../models/pagination.model';

@Injectable({ providedIn: 'root' })
export class TimeSlotService {
  private readonly apiUrl = `${environment.apiUrl}/time-slots`;

  constructor(private http: HttpClient) {}

  list(): Observable<SimpleCollection<TimeSlot>> {
    return this.http.get<SimpleCollection<TimeSlot>>(this.apiUrl);
  }
}
