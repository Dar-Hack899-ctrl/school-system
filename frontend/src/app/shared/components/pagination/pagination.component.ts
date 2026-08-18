import { Component, EventEmitter, Input, Output } from '@angular/core';
import { CommonModule } from '@angular/common';

/** مكوّن ترقيم صفحات عام يُستخدم في كل شاشات القوائم (طلاب/معلمين/مواد...) */
@Component({
  selector: 'app-pagination',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './pagination.component.html',
  styleUrl: './pagination.component.css',
})
export class PaginationComponent {
  @Input() currentPage = 1;
  @Input() lastPage = 1;
  @Input() total = 0;
  @Output() pageChange = new EventEmitter<number>();

  go(page: number): void {
    if (page < 1 || page > this.lastPage || page === this.currentPage) return;
    this.pageChange.emit(page);
  }
}
