<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            //ハウスを作成した管理者。1人が複数のハウスを持てる。アカウントが削除されてもハウスは残す
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
        });

        //作成済みのハウスは、そのハウス専用の管理者を作成者とする
        DB::table('users')->where('role', 'admin')->whereNotNull('house_id')->orderByDesc('id')->get(['id', 'house_id'])
            ->each(fn ($admin) => DB::table('houses')->where('id', $admin->house_id)->update(['owner_id' => $admin->id]));
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
        });
    }
};
