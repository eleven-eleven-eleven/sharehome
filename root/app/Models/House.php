<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//シェアハウス1棟を表すモデル。住民・リマインド・ユーザーはこの単位で管理される
class House extends Model
{
    protected $fillable = [
        'name',
        'address',
    ];

    public function residents()
    {
        return $this->hasMany(Resident::class);
    }

    public function reminds()
    {
        return $this->hasMany(Remind::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
