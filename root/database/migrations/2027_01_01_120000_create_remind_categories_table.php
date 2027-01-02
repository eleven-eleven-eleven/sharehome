<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    //リマインド登録画面で選べるカテゴリを、ハウスごとに記録するテーブル
    public function up(): void
    {
        Schema::create('remind_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->timestamps();
            $table->unique(['house_id', 'name']);
        });

        //既存のハウスには、これまで固定だった5つのカテゴリを登録しておく
        foreach (DB::table('houses')->orderBy('id')->pluck('id') as $houseId) {
            foreach (['Kitchen', 'Shower Room', 'Work Space', 'Trash', 'The other'] as $name) {
                DB::table('remind_categories')->insert([
                    'house_id' => $houseId, 'name' => $name, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('remind_categories');
    }
};
