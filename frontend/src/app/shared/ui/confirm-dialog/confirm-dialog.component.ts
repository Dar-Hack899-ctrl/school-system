import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ConfirmDialogService } from './confirm-dialog.service';

@Component({
  selector: 'app-confirm-dialog',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './confirm-dialog.component.html',
  styleUrl: './confirm-dialog.component.css',
})
export class ConfirmDialogComponent {
  readonly state = this.confirmDialog.state;

  constructor(private confirmDialog: ConfirmDialogService) {}

  respond(value: boolean): void {
    this.confirmDialog.respond(value);
  }
}
