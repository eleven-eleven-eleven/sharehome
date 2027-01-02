<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//シェアハウス1棟を表すモデル。住民・リマインド・ユーザーはこの単位で管理される
class House extends Model
{
    protected $fillable = [
        'name',
        'address',
        'invite_code',
        'invite_code_expires_at',
        'line_channel_access_token',
        'line_group_id',
        'answer_instructions',
        'demo_expires_at',
        'owner_id',
    ];

    //配列やJSONに変換したときに、トークンが含まれないようにする
    protected $hidden = [
        'line_channel_access_token',
    ];

    protected $casts = [
        'invite_code_expires_at' => 'datetime',
        'demo_expires_at' => 'datetime',
        //DBには暗号化して保存し、読み取るときに自動で復号する
        'line_channel_access_token' => 'encrypted',
    ];

    //招待コードの有効日数（発行・再発行した時点から数える）
    public const INVITE_CODE_VALID_DAYS = 7;

    //ハウスの作成時に、招待コードの発行とカテゴリの用意を自動で行う
    protected static function booted(): void
    {
        static::creating(function (House $house) {
            $house->invite_code ??= self::generateInviteCode();
            $house->invite_code_expires_at ??= now()->addDays(self::INVITE_CODE_VALID_DAYS);
        });

        //リマインドとルールのカテゴリも、最初から選べるものを用意しておく
        static::created(function (House $house) {
            $house->remindCategories()->createMany(array_map(fn ($name) => ['name' => $name], RemindCategory::DEFAULTS));
        });
    }

    //招待コードの有効期限が切れているか（期限が未設定の場合も、安全のため期限切れとして扱う）
    public function inviteCodeExpired(): bool
    {
        return $this->invite_code_expires_at === null || $this->invite_code_expires_at->isPast();
    }

    //LINE通知に必要な設定がそろっているか
    public function hasLineSettings(): bool
    {
        return $this->line_channel_access_token && $this->line_group_id;
    }

    //他のハウスと重複しない8文字の招待コードを作る（見間違えやすい 0 O 1 I L は使わない）
    public static function generateInviteCode(): string
    {
        $characters = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $characters[random_int(0, strlen($characters) - 1)];
            }
        } while (self::where('invite_code', $code)->exists());

        return $code;
    }

    //ハウスを作成した管理者
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function residents()
    {
        return $this->hasMany(Resident::class);
    }

    public function reminds()
    {
        return $this->hasMany(Remind::class);
    }

    //リマインドとルールの登録画面で選べるカテゴリ
    public function remindCategories()
    {
        return $this->hasMany(RemindCategory::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
