<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    //予定に、誰がどのリアクションを付けたかを記録するテーブル
    public function up(): void
    {
        Schema::create('schedule_reactions', function (Blueprint $table) {
            $table->id();
            //予定やユーザーが削除されたら、リアクションも一緒に消す
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            //絵文字そのものではなく、ScheduleReaction::TYPESのキー（likeなど）を保存する
            $table->string('reaction', 20);
            $table->timestamps();
            //1つの予定に付けられるのは、1人につき1つだけ
            $table->unique(['schedule_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_reactions');
    }
};
