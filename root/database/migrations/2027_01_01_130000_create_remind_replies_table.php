<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    //リマインドへの匿名の返信。誰が書いたか分からないよう、投稿者はあえて記録しない
    public function up(): void
    {
        Schema::create('remind_replies', function (Blueprint $table) {
            $table->id();
            //リマインドが削除されたら、返信も一緒に消す
            $table->foreignId('remind_id')->constrained()->cascadeOnDelete();
            $table->string('body', 500);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remind_replies');
    }
};
