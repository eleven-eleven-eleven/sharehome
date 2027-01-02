<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    //Home画面の「新着リマインド」を、誰が確認済みにしたかを記録する中間テーブル（house_rule_checksと同じ形）
    public function up(): void
    {
        Schema::create('remind_checks', function (Blueprint $table) {
            $table->foreignId('remind_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['remind_id', 'user_id']);
        });

        //これまでの確認済みは全員に共通だったため、同じハウスの全員が確認したものとして引き継ぐ
        DB::table('remind_checks')->insertUsing(
            ['remind_id', 'user_id'],
            DB::table('reminds')
                ->join('users', 'users.house_id', '=', 'reminds.house_id')
                ->where('reminds.is_checked', true)
                ->select('reminds.id', 'users.id')
        );

        Schema::table('reminds', function (Blueprint $table) {
            $table->dropColumn('is_checked');
        });
    }

    public function down(): void
    {
        Schema::table('reminds', function (Blueprint $table) {
            $table->boolean('is_checked')->default(false)->after('remind_date');
        });

        //1人でも確認していれば、全員に共通の確認済みに戻す
        DB::table('reminds')->whereIn('id', DB::table('remind_checks')->select('remind_id'))->update(['is_checked' => true]);

        Schema::dropIfExists('remind_checks');
    }
};
