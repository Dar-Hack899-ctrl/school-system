<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExamTypeController;
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\GradeLevelController;
use App\Http\Controllers\Api\SectionController;
use App\Http\Controllers\Api\SemesterController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\TimetableController;
use App\Http\Controllers\Api\TimeSlotController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| مسارات المصادقة (لا تحتاج تسجيل دخول)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| مسارات محمية (تتطلب توكن Sanctum صالح)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    // إحصائيات لوحة التحكم - محتوى مختلف تلقائياً حسب دور المستخدم الحالي
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

    /*
    |----------------------------------------------------------------
    | السنوات والفصول الدراسية (تُستخدم أساساً لتعبئة القوائم المنسدلة
    | في شاشات الفصول/الدرجات/الجدولة من الواجهة الأمامية)
    |----------------------------------------------------------------
    */
    Route::get('/academic-years', [AcademicYearController::class, 'index']);
    Route::get('/semesters', [SemesterController::class, 'index']);
    Route::middleware('role:admin,staff')->group(function () {
        Route::post('/academic-years', [AcademicYearController::class, 'store']);
        Route::put('/academic-years/{academicYear}', [AcademicYearController::class, 'update']);
        Route::post('/semesters', [SemesterController::class, 'store']);
    });

    /*
    |----------------------------------------------------------------
    | إدارة أكاديمية: مدير النظام + الإدارة فقط لهم صلاحية التعديل
    | (المعلمون وأولياء الأمور والطلاب يُسمح لهم بالقراءة فقط عبر
    |  الفلاتر الخاصة بهم التي ستُضاف لاحقاً - index هنا مفتوح لأي
    |  مستخدم مسجّل دخول لأن شاشات الجدولة والدرجات تحتاج قراءتها)
    |----------------------------------------------------------------
    */

    // الصفوف الدراسية (grade levels)
    Route::get('/grade-levels', [GradeLevelController::class, 'index']);
    Route::get('/grade-levels/{gradeLevel}', [GradeLevelController::class, 'show']);
    Route::middleware('role:admin,staff')->group(function () {
        Route::post('/grade-levels', [GradeLevelController::class, 'store']);
        Route::put('/grade-levels/{gradeLevel}', [GradeLevelController::class, 'update']);
        Route::delete('/grade-levels/{gradeLevel}', [GradeLevelController::class, 'destroy']);
        Route::put('/grade-levels/{gradeLevel}/subjects', [GradeLevelController::class, 'syncSubjects']);
    });

    // المواد الدراسية
    Route::get('/subjects', [SubjectController::class, 'index']);
    Route::get('/subjects/{subject}', [SubjectController::class, 'show']);
    Route::middleware('role:admin,staff')->group(function () {
        Route::post('/subjects', [SubjectController::class, 'store']);
        Route::put('/subjects/{subject}', [SubjectController::class, 'update']);
        Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy']);
    });

    // المعلمون
    Route::get('/teachers', [TeacherController::class, 'index']);
    Route::get('/teachers/{teacher}', [TeacherController::class, 'show']);
    Route::get('/teachers/{teacher}/schedule', [TeacherController::class, 'schedule']);
    Route::middleware('role:admin,staff')->group(function () {
        Route::post('/teachers', [TeacherController::class, 'store']);
        Route::put('/teachers/{teacher}', [TeacherController::class, 'update']);
        Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy']);
    });

    // الفصول (الشعب)
    Route::get('/sections', [SectionController::class, 'index']);
    Route::get('/sections/{section}', [SectionController::class, 'show']);
    Route::get('/sections/{section}/students', [SectionController::class, 'students']);
    Route::middleware('role:admin,staff')->group(function () {
        Route::post('/sections', [SectionController::class, 'store']);
        Route::put('/sections/{section}', [SectionController::class, 'update']);
        Route::delete('/sections/{section}', [SectionController::class, 'destroy']);
        Route::post('/sections/{section}/assign-students', [SectionController::class, 'assignStudents']);
    });

    // الطلاب
    Route::middleware('role:admin,staff,teacher')->group(function () {
        Route::get('/students', [StudentController::class, 'index']);
        Route::get('/students/{student}', [StudentController::class, 'show']);
        Route::get('/students/{student}/academic-record', [StudentController::class, 'academicRecord']);
    });
    Route::middleware('role:admin,staff')->group(function () {
        Route::post('/students', [StudentController::class, 'store']);
        Route::put('/students/{student}', [StudentController::class, 'update']);
        Route::delete('/students/{student}', [StudentController::class, 'destroy']);
    });

    /*
    |----------------------------------------------------------------
    | الحضور والغياب
    | - القراءة: admin, staff, teacher (المعلم يسجّل حضور فصوله)
    | - التسجيل: نفس الأدوار (يمكن لاحقاً تقييدها بمعلم فصل الحصة فقط)
    |----------------------------------------------------------------
    */
    Route::middleware('role:admin,staff,teacher')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'forSectionAndDate']);
        Route::post('/attendance/mark-bulk', [AttendanceController::class, 'markBulk']);
        Route::get('/attendance/students/{student}/history', [AttendanceController::class, 'studentHistory']);
        Route::get('/attendance/sections/{section}/report', [AttendanceController::class, 'sectionReport']);
    });

    /*
    |----------------------------------------------------------------
    | أنواع التقييم (اختبار شهري / نصفي / نهائي...)
    |----------------------------------------------------------------
    */
    Route::get('/exam-types', [ExamTypeController::class, 'index']);
    Route::middleware('role:admin,staff')->group(function () {
        Route::post('/exam-types', [ExamTypeController::class, 'store']);
        Route::put('/exam-types/{examType}', [ExamTypeController::class, 'update']);
        Route::delete('/exam-types/{examType}', [ExamTypeController::class, 'destroy']);
    });

    /*
    |----------------------------------------------------------------
    | الدرجات وحساب المعدلات وكشوف الدرجات
    |----------------------------------------------------------------
    */
    Route::middleware('role:admin,staff,teacher')->group(function () {
        Route::get('/grades', [GradeController::class, 'forSectionSubject']);
        Route::post('/grades/bulk', [GradeController::class, 'bulkStore']);
        Route::put('/grades/{grade}', [GradeController::class, 'update']);
        Route::delete('/grades/{grade}', [GradeController::class, 'destroy']);
        Route::get('/grades/students/{student}/transcript', [GradeController::class, 'studentTranscript']);
        Route::get('/grades/sections/{section}/ranking', [GradeController::class, 'sectionRanking']);
        Route::get('/grades/sections/{section}/subject-average', [GradeController::class, 'sectionSubjectAverage']);
    });

    /*
    |----------------------------------------------------------------
    | الجدولة الذكية للحصص الأسبوعية
    | - القراءة (عرض جدول فصل/معلم): أي مستخدم مسجّل دخول (طالب/ولي أمر يشاهد فقط)
    | - التوليد التلقائي والتعديل اليدوي: admin, staff فقط
    |----------------------------------------------------------------
    */
    Route::get('/timetable/sections/{section}', [TimetableController::class, 'sectionTimetable']);
    Route::get('/timetable/teachers/{teacher}', [TimetableController::class, 'teacherTimetable']);
    Route::middleware('role:admin,staff')->group(function () {
        Route::post('/timetable/generate', [TimetableController::class, 'generate']);
        Route::post('/timetable/entries', [TimetableController::class, 'store']);
        Route::put('/timetable/entries/{classSchedule}', [TimetableController::class, 'update']);
        Route::delete('/timetable/entries/{classSchedule}', [TimetableController::class, 'destroy']);
        Route::post('/timetable/entries/{classSchedule}/unlock', [TimetableController::class, 'unlock']);
    });

    // الحصص الزمنية (إعدادات اليوم الدراسي والفسحة)
    Route::get('/time-slots', [TimeSlotController::class, 'index']);
    Route::middleware('role:admin,staff')->group(function () {
        Route::post('/time-slots', [TimeSlotController::class, 'store']);
        Route::put('/time-slots/{timeSlot}', [TimeSlotController::class, 'update']);
        Route::delete('/time-slots/{timeSlot}', [TimeSlotController::class, 'destroy']);
    });
});
