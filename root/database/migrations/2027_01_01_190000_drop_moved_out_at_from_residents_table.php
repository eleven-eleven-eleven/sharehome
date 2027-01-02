<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    //退去日は入力する画面がなく使われていないため削除する（退去した住民は、管理画面からアカウントごと削除する）
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropColumn('moved_out_at');
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->date('moved_out_at')->nullable();
        });
    }
};
