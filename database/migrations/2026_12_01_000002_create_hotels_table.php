<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Таблиця 3 методички — items. У предметній області «бронювання готелів»
 * основним об'єктом є готель, тому таблиця має назву hotels.
 * Обов'язкові поля items збережено з тими самими іменами:
 * id, category_id, created_by, title, description, starts_at, ends_at,
 * capacity, image_path, status, created_at, updated_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 150);
            $table->string('slug', 180)->unique();
            $table->string('city', 100);
            $table->string('address', 255);
            $table->unsignedTinyInteger('stars')->default(3);
            $table->string('short_description', 255);
            $table->text('description');
            // Початок і завершення сезону роботи готелю (період, у межах якого можна бронювати).
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->time('check_in_time')->default('14:00');
            $table->time('check_out_time')->default('12:00');
            // Максимальна кількість місць = загальна кількість номерів готелю.
            $table->unsignedInteger('capacity');
            $table->string('image_path')->nullable();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index('city');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotels');
    }
};
