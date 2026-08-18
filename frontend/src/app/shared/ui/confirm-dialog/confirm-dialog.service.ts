import { Injectable, signal } from '@angular/core';

interface ConfirmState {
  message: string;
  resolve: (value: boolean) => void;
}

/**
 * خدمة تأكيد بسيطة تُستبدل بها confirm() الأصلية في المتصفح (لا تُنسّق بشكل جيد
 * ولا تدعم RTL). تُعرض من <app-confirm-dialog> في main-layout.
 * الاستخدام: const ok = await this.confirmDialog.ask('هل أنت متأكد من الحذف؟');
 */
@Injectable({ providedIn: 'root' })
export class ConfirmDialogService {
  readonly state = signal<ConfirmState | null>(null);

  ask(message: string): Promise<boolean> {
    return new Promise((resolve) => {
      this.state.set({ message, resolve });
    });
  }

  respond(value: boolean): void {
    this.state()?.resolve(value);
    this.state.set(null);
  }
}
