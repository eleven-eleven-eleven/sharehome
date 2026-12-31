<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_id')->nullable()->constrained('houses');
            //登録者。アカウントが削除されても予定は残す
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 100);
            $table->date('date');
            //開始時刻が空の場合は終日の予定として扱う
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('memo', 500)->nullable();
            $table->timestamps();

            $table->index(['house_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
