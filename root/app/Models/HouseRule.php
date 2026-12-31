<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//ハウスルール（1件につき1つのルール）
class HouseRule extends Model
{
    protected $fillable = [
        'house_id',
        'category',
        'content',
    ];

    public function house()
    {
        return $this->belongsTo(House::class);
    }

    //Home画面でこのルールをチェック済みにしたユーザー
    public function checkedUsers()
    {
        return $this->belongsToMany(User::class, 'house_rule_checks');
    }
}
