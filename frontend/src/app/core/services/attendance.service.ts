import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { AttendanceRecord, AttendanceStatus } from '../models/attendance-grade.model';

export interface MarkBulkAttendancePayload {
  section_id: number;
  date: string;
  records: { student_id: number; status: AttendanceStatus; notes?: string }[];
}

export interface AttendanceHistoryEntry {
  id: number;
  date: string;
  status: AttendanceStatus;
  status_label: string;
  notes: string | null;
}

export interface AttendanceHistoryResponse {
  data: AttendanceHistoryEntry[];
  summary: {
    total_days: number;
    present: number;
    absent: number;
    excused: number;
    attendance_rate: number;
  };
}

export interface SectionAttendanceReportRow {
  student_id: number;
  student_number: string;
  student_name: string;
  attendance_rate: number;
}

@Injectable({ providedIn: 'root' })
export class AttendanceService {
  private readonly apiUrl = `${environment.apiUrl}/attendance`;

  constructor(private http: HttpClient) {}

  forSectionAndDate(sectionId: number, date: string): Observable<{ data: AttendanceRecord[] }> {
    return this.http.get<{ data: AttendanceRecord[] }>(this.apiUrl, {
      params: { section_id: String(sectionId), date },
    });
  }

  markBulk(payload: MarkBulkAttendancePayload): Observable<{ message: string; saved_count: number }> {
    return this.http.post<{ message: string; saved_count: number }>(`${this.apiUrl}/mark-bulk`, payload);
  }

  studentHistory(studentId: number, from?: string, to?: string): Observable<AttendanceHistoryResponse> {
    const params: Record<string, string> = {};
    if (from) params['from'] = from;
    if (to) params['to'] = to;
    return this.http.get<AttendanceHistoryResponse>(`${this.apiUrl}/students/${studentId}/history`, { params });
  }

  sectionReport(sectionId: number, from?: string, to?: string): Observable<{ data: SectionAttendanceReportRow[] }> {
    const params: Record<string, string> = {};
    if (from) params['from'] = from;
    if (to) params['to'] = to;
    return this.http.get<{ data: SectionAttendanceReportRow[] }>(`${this.apiUrl}/sections/${sectionId}/report`, { params });
  }
}
