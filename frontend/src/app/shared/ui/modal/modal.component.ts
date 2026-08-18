import { Component, EventEmitter, Input, Output } from '@angular/core';
import { CommonModule } from '@angular/common';

/**
 * غلاف نافذة منبثقة عام (Modal) يُستخدم لكل نماذج الإضافة/التعديل في النظام
 * (الطالب، المعلم، الفصل، المادة...) بدل تكرار HTML/CSS النافذة في كل شاشة.
 * الاستخدام: <app-modal [open]="showForm()" title="إضافة طالب" (closed)="showForm.set(false)">
 *              <ng-content></ng-content> يوضع هنا محتوى النموذج نفسه
 *            </app-modal>
 */
@Component({
  selector: 'app-modal',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './modal.component.html',
  styleUrl: './modal.component.css',
})
export class ModalComponent {
  @Input() open = false;
  @Input() title = '';
  @Input() maxWidth = '560px';
  @Output() closed = new EventEmitter<void>();

  close(): void {
    this.closed.emit();
  }
}
