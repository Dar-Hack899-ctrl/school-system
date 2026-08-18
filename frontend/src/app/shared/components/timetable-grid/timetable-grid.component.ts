import { Component, EventEmitter, Input, Output } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ClassScheduleEntry, TimeSlot, WEEK_DAYS } from '../../../core/models/timetable.model';

export interface CellClickEvent {
  day: number;
  timeSlot: TimeSlot;
  entry: ClassScheduleEntry | null;
}

/**
 * شبكة الجدول الأسبوعي: صفوف = الحصص الزمنية (بما فيها الفسحة)، أعمدة = أيام الأسبوع.
 * تُستخدم لعرض جدول فصل أو جدول معلم على حدٍ سواء (نفس شكل البيانات entries).
 * عند editable=true، يمكن النقر على أي خلية (غير الفسحة) لإضافة/تعديل حصة (يُصدَر cellClick).
 */
@Component({
  selector: 'app-timetable-grid',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './timetable-grid.component.html',
  styleUrl: './timetable-grid.component.css',
})
export class TimetableGridComponent {
  @Input({ required: true }) timeSlots: TimeSlot[] = [];
  @Input({ required: true }) entries: ClassScheduleEntry[] = [];
  @Input() editable = false;
  @Output() cellClick = new EventEmitter<CellClickEvent>();

  readonly weekDays = WEEK_DAYS;

  get sortedSlots(): TimeSlot[] {
    return [...this.timeSlots].sort((a, b) => a.period_number - b.period_number);
  }

  entryFor(day: number, timeSlotId: number): ClassScheduleEntry | null {
    return this.entries.find((e) => e.day_of_week === day && e.time_slot?.id === timeSlotId) ?? null;
  }

  onCellClick(day: number, timeSlot: TimeSlot): void {
    if (!this.editable || timeSlot.is_break) return;
    this.cellClick.emit({ day, timeSlot, entry: this.entryFor(day, timeSlot.id) });
  }
}
