<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PemeriksaanBarang extends Model
{
    protected $table = 'pemeriksaan_barang';

    protected $primaryKey = 'id_pemeriksaan';

    public $timestamps = false;

    protected $fillable = ['id_pemesanan', 'id_user', 'tanggal_pemeriksaan', 'catatan'];

    protected $casts = ['tanggal_pemeriksaan' => 'datetime'];

    public function pemesanan()
    {
        return $this->belongsTo(Pemesanan::class, 'id_pemesanan', 'id_pemesanan');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
