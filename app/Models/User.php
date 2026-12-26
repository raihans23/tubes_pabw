<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $primaryKey = 'id_user';

    public $timestamps = false;

    protected $fillable = ['nama', 'email', 'password', 'role'];

    protected $hidden = ['password'];

    public function getAuthIdentifierName()
    {
        return 'id_user';
    }

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'id_user', 'id_user');
    }

    public function riwayatStok()
    {
        return $this->hasMany(RiwayatStok::class, 'id_user', 'id_user');
    }

    public function isKasir(): bool
    {
        return strtolower((string) $this->role) === 'kasir';
    }
}
