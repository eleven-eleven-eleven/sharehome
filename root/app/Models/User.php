<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'house_id',
        'theme_color',
        'locale',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function resident()
    {
        return $this->hasOne(Resident::class);
    }
    public function house()
    {
        return $this->belongsTo(House::class);
    }
    public function isAdmin():bool
    {
        return $this->role === 'admin';
    }

    //管理できるハウスの絞り込み（管理ユーザーに対してだけ使う）
    //house_idが空の管理者は全ハウス、入っている管理者（ワークスペース作成者）は所属するハウスと自分が作成したハウスを管理できる
    public function manageableHouses(): Builder
    {
        return House::query()->when($this->house_id !== null, fn ($q) => $q->where(
            fn ($q2) => $q2->whereKey($this->house_id)->orWhere('owner_id', $this->id)
        ));
    }

    //指定したハウスを管理できるか
    public function canManageHouse(int $houseId): bool
    {
        return $this->isAdmin() && $this->manageableHouses()->whereKey($houseId)->exists();
    }
}
