import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { NotificationService } from '../../services/notification.service';

@Component({
  selector: 'app-toast',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './toast.component.html',
  styleUrl: './toast.component.css',
})
export class ToastComponent {
  readonly toasts = this.notify.toasts;

  constructor(private notify: NotificationService) {}

  dismiss(id: number): void {
    this.notify.dismiss(id);
  }
}
