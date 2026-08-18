import { Injectable, signal } from '@angular/core';

export interface Toast {
  id: number;
  type: 'success' | 'error';
  message: string;
}

/**
 * خدمة إشعارات بسيطة قائمة على Signals، تُعرض من مكوّن <app-toast> في app.component.
 * أي شاشة في النظام تستدعي notify.success('تم الحفظ') أو notify.error('...') مباشرة
 * بعد أي عملية إنشاء/تعديل/حذف بدل تكرار منطق عرض رسالة النجاح/الخطأ في كل مكوّن.
 */
@Injectable({ providedIn: 'root' })
export class NotificationService {
  private readonly _toasts = signal<Toast[]>([]);
  readonly toasts = this._toasts.asReadonly();
  private nextId = 1;

  success(message: string): void {
    this.push('success', message);
  }

  error(message: string): void {
    this.push('error', message);
  }

  dismiss(id: number): void {
    this._toasts.update((list) => list.filter((t) => t.id !== id));
  }

  private push(type: Toast['type'], message: string): void {
    const id = this.nextId++;
    this._toasts.update((list) => [...list, { id, type, message }]);
    setTimeout(() => this.dismiss(id), 4000);
  }
}
