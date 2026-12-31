<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('house_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_id')->nullable()->constrained('houses');
            $table->string('category', 50);
            $table->string('content', 500);
            $table->timestamps();
        });

        //これまでテキストファイルで管理していたルールを、全ハウスに取り込む
        $rules = $this->rulesFromFile();
        foreach (DB::table('houses')->orderBy('id')->pluck('id') as $houseId) {
            DB::table('house_rules')->insert(array_map(fn ($rule) => [
                ...$rule,
                'house_id' => $houseId,
                //既存ルールは登録日が不明。nullにしておき、Home画面の「新規ルール」に出ないようにする
                'created_at' => null,
                'updated_at' => null,
            ], $rules));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('house_rules');
    }

    //「【カテゴリ】」の行と「- ルール」の行を読み取り、1ルール1件の配列にする
    private function rulesFromFile(): array
    {
        $path = storage_path('rules/house_rules.txt');
        if (! file_exists($path)) {
            return [];
        }

        $rules = [];
        $category = 'その他';
        foreach (preg_split('/\R/u', file_get_contents($path)) as $line) {
            if (preg_match('/^【(.+)】\s*$/u', $line, $matches)) {
                $category = $matches[1];
            } elseif (preg_match('/^-\s*(.+?)\s*$/u', $line, $matches)) {
                $rules[] = ['category' => $category, 'content' => $matches[1]];
            }
        }

        return $rules;
    }
};
