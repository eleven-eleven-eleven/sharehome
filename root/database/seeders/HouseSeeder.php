<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\House;

class HouseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // ローカル開発で管理画面のハウス切替を確認するためのテスト用2件目のハウス
        // 1件目（シェアハウス本館）はhouse_id追加マイグレーションで作成済み
        if (app()->isLocal()) {
            House::firstOrCreate(
                ['name' => 'シェアハウス別館'],
                ['address' => null]
            );
        }
    }
}
