<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->foreignId('capster_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status')->default('Terkonfirmasi');
            $table->string('payment_method')->default('QRIS');
            $table->string('payment_status')->default('Menunggu');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('fee')->default(2000);
            $table->unsignedInteger('total');
            $table->dateTime('reserved_at');
            $table->dateTime('ends_at');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
