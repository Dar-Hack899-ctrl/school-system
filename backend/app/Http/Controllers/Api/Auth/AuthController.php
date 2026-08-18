<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    /**
     * تسجيل الدخول: البريد الإلكتروني وكلمة المرور -> إرجاع Sanctum Token + بيانات المستخدم والدور
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات الدخول غير صحيحة',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'هذا الحساب معطّل، يرجى مراجعة إدارة المدرسة',
            ], 403);
        }

        // حذف التوكنات القديمة (اختياري - جلسة واحدة فقط في كل مرة)
        // $user->tokens()->delete();

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح',
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    /**
     * تسجيل الخروج: إلغاء التوكن الحالي فقط
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'تم تسجيل الخروج بنجاح']);
    }

    /**
     * بيانات المستخدم الحالي (يُستخدم في Angular عند تحميل التطبيق للتحقق من الجلسة)
     */
    public function me(Request $request)
    {
        return response()->json([
            'user' => $this->formatUser($request->user()),
        ]);
    }

    /**
     * تغيير كلمة المرور للمستخدم الحالي
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'كلمة المرور الحالية غير صحيحة'], 422);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        return response()->json(['message' => 'تم تغيير كلمة المرور بنجاح']);
    }

    private function formatUser(User $user): array
    {
        $extra = [];

        if ($user->role === User::ROLE_TEACHER && $user->teacher) {
            $extra['teacher_id'] = $user->teacher->id;
        }

        if ($user->role === User::ROLE_STUDENT && $user->student) {
            $extra['student_id'] = $user->student->id;
            $extra['section_id'] = $user->student->section_id;
        }

        if ($user->role === User::ROLE_PARENT && $user->guardianProfile) {
            $extra['guardian_id'] = $user->guardianProfile->id;
        }

        return array_merge([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'avatar' => $user->avatar,
        ], $extra);
    }
}
