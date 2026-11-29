<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('house_id')->nullable()->after('role')->constrained('houses');
        });

        //管理者以外の既存ユーザーはデフォルトハウス（houses先頭行）に所属させる
        //adminはハウスを毎回セッションで選ぶため house_id は null のままにする
        $defaultHouseId = DB::table('houses')->orderBy('id')->value('id');
        DB::table('users')->where('role', '!=', 'admin')->update(['house_id' => $defaultHouseId]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('house_id');
        });
    }
};
