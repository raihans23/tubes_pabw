<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPemesanan extends Model
{
    protected $table = 'detail_pemesanan';

    protected $primaryKey = 'id_detail_pemesanan';

    public $timestamps = false;

    protected $fillable = [
        'id_pemesanan', 'id_barang', 'jumlah_pesan', 'harga_pesan',
        'jumlah_diperiksa', 'jumlah_layak', 'jumlah_tidak_layak', 'catatan_pemeriksaan',
    ];

    protected $casts = [
        'jumlah_pesan' => 'integer',
        'harga_pesan' => 'decimal:2',
        'jumlah_diperiksa' => 'integer',
        'jumlah_layak' => 'integer',
        'jumlah_tidak_layak' => 'integer',
    ];

    public function pemesanan()
    {
        return $this->belongsTo(Pemesanan::class, 'id_pemesanan', 'id_pemesanan');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }
}
