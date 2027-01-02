<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//リマインドとルールの登録画面で共用するカテゴリ（ハウスごとに追加・削除できる）
//リマインドとルールにはカテゴリ名をそのまま保存しているため、ここから削除しても登録済みのデータは変わらない
class RemindCategory extends Model
{
    //ハウスの作成時に最初から用意しておくカテゴリ
    public const DEFAULTS = ['Kitchen', 'Shower Room', 'Work Space', 'Trash', 'The other'];

    protected $fillable = [
        'house_id',
        'name',
    ];

    public function house()
    {
        return $this->belongsTo(House::class);
    }
}
