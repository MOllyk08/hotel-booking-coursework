<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Таблиця 4 методички — applications. У предметній області заявка — це
 * бронювання, тому таблиця має назву bookings. Обов'язкові поля збережено:
 * id, user_id, hotel_id (= item_id), status (active, cancelled), часові позначки.
 * Пара user_id + hotel_id унікальна, як вимагає методичка.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hotel_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedTinyInteger('guests');
            $table->unsignedSmallInteger('nights');
            $table->unsignedInteger('price_per_night');
            $table->unsignedInteger('total_price');
            $table->enum('status', ['active', 'cancelled'])->default('active');
            $table->string('comment', 500)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'hotel_id']);
            $table->index(['room_id', 'status', 'check_in', 'check_out']);
            $table->index(['hotel_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
