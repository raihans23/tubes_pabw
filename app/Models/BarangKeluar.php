<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangKeluar extends Model
{
    protected $table = 'barang_keluar';

    protected $primaryKey = 'id_keluar';

    public $timestamps = false;

    protected $fillable = ['kode_keluar', 'tanggal_keluar', 'id_user', 'lokasi_stok', 'alasan'];

    protected $casts = ['tanggal_keluar' => 'datetime'];

    public function details()
    {
        return $this->hasMany(DetailBarangKeluar::class, 'id_keluar', 'id_keluar');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
