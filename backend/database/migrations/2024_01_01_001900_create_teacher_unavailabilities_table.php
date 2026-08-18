<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // أوقات لا يستطيع فيها المعلم التدريس (اختياري) - يراعيها المولّد التلقائي
        Schema::create('teacher_unavailabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->foreignId('time_slot_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['teacher_id', 'day_of_week', 'time_slot_id'], 'uniq_teacher_unavail');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_unavailabilities');
    }
};
