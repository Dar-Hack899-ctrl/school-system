<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // خطة المواد لكل صف: كم حصة أسبوعياً لكل مادة في كل صف دراسي
        Schema::create('grade_level_subject', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_level_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekly_periods'); // عدد الحصص الأسبوعية
            $table->timestamps();
            $table->unique(['grade_level_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_level_subject');
    }
};
