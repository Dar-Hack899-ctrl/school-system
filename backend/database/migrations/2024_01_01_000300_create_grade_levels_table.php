<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // الصفوف الدراسية: من الأول الأساسي (1) إلى الثالث الثانوي (12)
        Schema::create('grade_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name');            // مثال: الصف الأول الأساسي
            $table->unsignedTinyInteger('level_order')->unique(); // 1..12 لترتيب الصفوف
            // ابتدائي / إعدادي (متوسط) / ثانوي
            $table->enum('stage', ['primary', 'middle', 'secondary']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_levels');
    }
};
