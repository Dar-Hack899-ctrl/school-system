import { HttpInterceptorFn, HttpErrorResponse } from '@angular/common/http';
import { inject } from '@angular/core';
import { catchError, throwError } from 'rxjs';
import { AuthService } from '../services/auth.service';

/**
 * Interceptor وظيفي (functional interceptor - أسلوب Angular الحديث):
 * 1) يُرفق توكن Sanctum تلقائياً بكل طلب متجه لـ API (Authorization: Bearer ...).
 * 2) عند استجابة 401 (توكن منتهي أو غير صالح) يُسجِّل الخروج تلقائياً محلياً ويُعيد
 *    التوجيه لصفحة الدخول، فلا تحتاج كل شاشة في التطبيق للتحقق من هذا يدوياً بنفسها.
 */
export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const authService = inject(AuthService);
  const token = authService.getToken();

  const authorizedReq = token
    ? req.clone({ setHeaders: { Authorization: `Bearer ${token}`, Accept: 'application/json' } })
    : req.clone({ setHeaders: { Accept: 'application/json' } });

  return next(authorizedReq).pipe(
    catchError((error: HttpErrorResponse) => {
      if (error.status === 401) {
        authService.forceLocalLogout();
      }
      return throwError(() => error);
    }),
  );
};
