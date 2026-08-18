<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // الحصص الزمنية اليومية (تشمل الفسحة) - تُستخدم كقالب لكل أيام الأسبوع
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('period_number'); // ترتيب الحصة في اليوم
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_break')->default(false); // true = فسحة (لا تُستخدم للجدولة)
            $table->string('label')->nullable(); // مثال: الحصة الأولى / الفسحة
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_slots');
    }
};
