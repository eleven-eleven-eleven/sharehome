<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//リマインドへの匿名の返信（投稿者は記録しない）
class RemindReply extends Model
{
    protected $fillable = [
        'remind_id',
        'body',
    ];

    public function remind()
    {
        return $this->belongsTo(Remind::class);
    }
}
