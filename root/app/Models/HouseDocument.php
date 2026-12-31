<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//管理者がハウスごとに登録する資料（住民規約・ゴミの分別表など）
class HouseDocument extends Model
{
    protected $fillable = [
        'house_id',
        'original_name',
        'file_path',
        'content',
    ];

    public function house()
    {
        return $this->belongsTo(House::class);
    }
}
