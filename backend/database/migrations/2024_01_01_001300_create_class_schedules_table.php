<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // الجدول الدراسي الأسبوعي المُنشأ (يدوياً أو تلقائياً)
        Schema::create('class_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('time_slot_id')->constrained()->cascadeOnDelete();
            // 1=الأحد ... 5=الخميس (قابل للتعديل حسب أيام الدوام)
            $table->unsignedTinyInteger('day_of_week');
            $table->boolean('is_locked')->default(false); // true = تم تثبيتها يدوياً، لا يعدلها المولّد التلقائي
            $table->timestamps();

            // لا يمكن أن يكون لنفس الفصل حصتان في نفس الوقت
            $table->unique(['section_id', 'day_of_week', 'time_slot_id', 'academic_year_id'], 'uniq_section_slot');
            // لا يمكن أن يكون المعلم في فصلين بنفس الوقت
            $table->unique(['teacher_id', 'day_of_week', 'time_slot_id', 'academic_year_id'], 'uniq_teacher_slot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_schedules');
    }
};
