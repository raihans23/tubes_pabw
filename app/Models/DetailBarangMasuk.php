<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailBarangMasuk extends Model
{
    protected $table = 'detail_barang_masuk';

    protected $primaryKey = 'id_detail_masuk';

    public $timestamps = false;

    protected $fillable = ['id_masuk', 'id_barang', 'jumlah', 'harga_beli', 'id_detail_pemesanan'];

    protected $casts = [
        'jumlah' => 'integer',
        'harga_beli' => 'decimal:2',
    ];

    public function barangMasuk()
    {
        return $this->belongsTo(BarangMasuk::class, 'id_masuk', 'id_masuk');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }
}
