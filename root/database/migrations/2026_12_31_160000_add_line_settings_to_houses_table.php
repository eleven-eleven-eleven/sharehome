<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            //アクセストークンは暗号化して保存する（暗号化すると長くなるためtext型）
            $table->text('line_channel_access_token')->nullable();
            $table->string('line_group_id', 100)->nullable();
        });

        //これまで全ハウス共通で使っていた.envのLINE設定を、Epkotの設定として引き継ぐ
        $token = config('services.line.channel_access_token');
        $groupId = config('services.line.group_id');
        if ($token && $groupId) {
            DB::table('houses')->where('name', 'Epkot')->update([
                'line_channel_access_token' => Crypt::encryptString($token),
                'line_group_id' => $groupId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropColumn(['line_channel_access_token', 'line_group_id']);
        });
    }
};
