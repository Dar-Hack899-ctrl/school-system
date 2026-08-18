<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // ملاحظة: لا نستخدم EnsureFrontendRequestsAreStateful (مصادقة SPA بالكوكيز)
        // لأن النظام يعتمد بالكامل على Bearer Token عبر Sanctum (يُرفق تلقائياً من
        // authInterceptor في Angular مع كل طلب) — هذا الوسيط غير مطلوب هنا ويتطلب
        // جدول "sessions" غير موجود في مخطط قاعدة بياناتنا، لذا أُزيل عمداً.

        // تسجيل ميدلوير الصلاحيات باسم مستعار "role"
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
