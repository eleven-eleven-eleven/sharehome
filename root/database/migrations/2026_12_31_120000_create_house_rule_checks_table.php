<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    //Home画面の「新規ルール」を、誰がチェック済みにしたかを記録する中間テーブル
    public function up(): void
    {
        Schema::create('house_rule_checks', function (Blueprint $table) {
            $table->foreignId('house_rule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['house_rule_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('house_rule_checks');
    }
};
