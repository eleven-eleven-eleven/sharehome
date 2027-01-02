<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//カレンダーに表示するハウス共有の予定
class Schedule extends Model
{
    protected $fillable = [
        'house_id',
        'user_id',
        'title',
        'date',
        'start_time',
        'end_time',
        'memo',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    //予定の登録者
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    //この予定に付けられたリアクション
    public function reactions()
    {
        return $this->hasMany(ScheduleReaction::class);
    }

    public function house()
    {
        return $this->belongsTo(House::class);
    }

    //表示用の時刻（例：18:00〜20:00）。終日の予定はnullを返す
    public function timeLabel(): ?string
    {
        if (! $this->start_time) {
            return null;
        }

        //DBからは「18:00:00」の形で返るため、先頭5文字（時:分）だけを使う
        return substr($this->start_time, 0, 5)
            .($this->end_time ? '〜'.substr($this->end_time, 0, 5) : '');
    }
}
