<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//予定に付けられたリアクション（1つの予定につき1人1つまで）
class ScheduleReaction extends Model
{
    //付けられるリアクションの種類（キーをDBに保存し、絵文字は表示にだけ使う）
    public const TYPES = [
        'done' => '✅',
        'like' => '👍',
        'idea' => '💡',
        'sparkles' => '✨',
        'fire' => '🔥',
    ];

    protected $fillable = [
        'schedule_id',
        'user_id',
        'reaction',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
