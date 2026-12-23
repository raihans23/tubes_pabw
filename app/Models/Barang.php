<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $table = 'barang';

    protected $primaryKey = 'id_barang';

    public $timestamps = false;

    protected $fillable = [
        'nama_barang', 'sku', 'id_kategori', 'id_supplier',
        'harga_modal', 'harga_jual', 'foto', 'status',
    ];

    protected $casts = [
        'harga_modal' => 'decimal:2',
        'harga_jual' => 'decimal:2',
    ];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'id_supplier', 'id_supplier');
    }

    public function stok()
    {
        return $this->hasMany(StokBarang::class, 'id_barang', 'id_barang');
    }

    public function stokKasir()
    {
        return $this->hasOne(StokBarang::class, 'id_barang', 'id_barang')->where('lokasi_stok', 'KASIR');
    }

    public function detailTransaksi()
    {
        return $this->hasMany(DetailTransaksi::class, 'id_barang', 'id_barang');
    }
}
