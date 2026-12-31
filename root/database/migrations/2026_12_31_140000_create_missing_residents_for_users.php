<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

//住民データがないためプロフィールを編集できなかった一般ユーザーに、空のプロフィールを作成する
return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')
            ->where('role', 'user')
            ->whereNotNull('house_id')
            ->whereNotExists(fn ($q) => $q->from('residents')->whereColumn('residents.user_id', 'users.id'))
            ->get();

        foreach ($users as $user) {
            DB::table('residents')->insert([
                'user_id' => $user->id,
                'house_id' => $user->house_id,
                'name' => $user->name,
                'likes' => '',
                'cant_eat' => '',
                'bio' => '',
                'image_path' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        //作成後に本人が編集している可能性があるため、自動では削除しない
    }
};
