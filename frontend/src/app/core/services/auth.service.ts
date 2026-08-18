import { Injectable, computed, signal } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Router } from '@angular/router';
import { Observable, tap } from 'rxjs';
import { environment } from '../../../environments/environment';
import { LoginResponse, User, UserRole } from '../models/user.model';

const TOKEN_KEY = 'school_auth_token';
const USER_KEY = 'school_auth_user';

/**
 * خدمة المصادقة: تسجيل الدخول/الخروج، تخزين التوكن، وحالة المستخدم الحالي
 * كـ Signal يمكن لأي مكوّن الاشتراك فيه مباشرة (currentUser، isAuthenticated).
 */
@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly apiUrl = environment.apiUrl;

  private readonly _currentUser = signal<User | null>(this.readStoredUser());
  readonly currentUser = this._currentUser.asReadonly();
  readonly isAuthenticated = computed(() => this._currentUser() !== null);

  constructor(
    private http: HttpClient,
    private router: Router,
  ) {}

  login(email: string, password: string): Observable<LoginResponse> {
    return this.http.post<LoginResponse>(`${this.apiUrl}/login`, { email, password }).pipe(
      tap((res) => {
        localStorage.setItem(TOKEN_KEY, res.token);
        localStorage.setItem(USER_KEY, JSON.stringify(res.user));
        this._currentUser.set(res.user);
      }),
    );
  }

  /**
   * التحقق من التوكن المخزَّن محلياً عند إعادة تحميل الصفحة، عبر جلب بيانات
   * المستخدم الحالي فعلياً من الخادم (GET /me) بدل الوثوق بالنسخة المخزَّنة فقط.
   */
  fetchCurrentUser(): Observable<{ user: User }> {
    return this.http.get<{ user: User }>(`${this.apiUrl}/me`).pipe(
      tap((res) => {
        localStorage.setItem(USER_KEY, JSON.stringify(res.user));
        this._currentUser.set(res.user);
      }),
    );
  }

  logout(): void {
    // نستدعي الـ API لإلغاء التوكن الحالي على الخادم، ونمسح الحالة المحلية فوراً
    // بغض النظر عن نجاح الطلب (مثلاً لو انقطع الاتصال، يجب أن يخرج المستخدم محلياً على أي حال)
    this.http.post(`${this.apiUrl}/logout`, {}).subscribe({
      complete: () => this.clearSessionAndRedirect(),
      error: () => this.clearSessionAndRedirect(),
    });
  }

  private clearSessionAndRedirect(): void {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
    this._currentUser.set(null);
    this.router.navigate(['/login']);
  }

  /** تُستخدم من الـ Interceptor عند تعذّر تحديث الجلسة (401) دون انتظار استجابة logout */
  forceLocalLogout(): void {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
    this._currentUser.set(null);
    this.router.navigate(['/login']);
  }

  getToken(): string | null {
    return localStorage.getItem(TOKEN_KEY);
  }

  hasRole(...roles: UserRole[]): boolean {
    const user = this._currentUser();
    return !!user && roles.includes(user.role);
  }

  private readStoredUser(): User | null {
    const raw = localStorage.getItem(USER_KEY);
    if (!raw) return null;
    try {
      return JSON.parse(raw) as User;
    } catch {
      return null;
    }
  }
}
