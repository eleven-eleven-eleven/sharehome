<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // ローカル開発でログイン確認するためのテストユーザー。本番環境では作らない。
        if (app()->isLocal()) {
            User::updateOrCreate(
                ['email' => 'test@example.com'],
                [
                    'name' => 'テストユーザー',
                    'password' => Hash::make('password'),
                    'role' => 'user',
                    'email_verified_at' => now(),
                ]
            );

            //管理画面調整用のテスト管理者ユーザー
            User::updateOrCreate(
                ['email' => 'admin@example.com'],
                [
                    'name' => 'テスト管理者',
                    'password' => Hash::make('password'),
                    'role' => 'admin',
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
