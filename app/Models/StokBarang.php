<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokBarang extends Model
{
    protected $table = 'stok_barang';

    protected $primaryKey = 'id_stok';

    public $timestamps = false;

    protected $fillable = ['id_barang', 'lokasi_stok', 'jumlah_stok'];

    protected $casts = ['jumlah_stok' => 'integer'];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }
}
