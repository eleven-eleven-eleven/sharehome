<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Remind extends Model
{
    protected $fillable =[
        'title',
        'comment',
        'image_path',
        'category',
        'remind_date',
        'house_id',
    ];

    //このリマインドへの匿名の返信（古い順）
    public function replies()
    {
        return $this->hasMany(RemindReply::class)->orderBy('id');
    }

    //Home画面でこのリマインドを確認済みにしたユーザー
    public function checkedUsers()
    {
        return $this->belongsToMany(User::class, 'remind_checks');
    }

    public function house()
    {
        return $this->belongsTo(House::class);
    }

}

