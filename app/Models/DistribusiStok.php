<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistribusiStok extends Model
{
    protected $table = 'distribusi_stok';

    protected $primaryKey = 'id_distribusi';

    public $timestamps = false;

    protected $fillable = ['kode_distribusi', 'tanggal_distribusi', 'id_user', 'catatan'];

    protected $casts = ['tanggal_distribusi' => 'datetime'];

    public function details()
    {
        return $this->hasMany(DetailDistribusi::class, 'id_distribusi', 'id_distribusi');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
