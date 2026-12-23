<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangMasuk extends Model
{
    protected $table = 'barang_masuk';

    protected $primaryKey = 'id_masuk';

    public $timestamps = false;

    protected $fillable = ['kode_masuk', 'tanggal_masuk', 'id_supplier', 'id_user', 'catatan', 'id_pemeriksaan'];

    protected $casts = ['tanggal_masuk' => 'datetime'];

    public function details()
    {
        return $this->hasMany(DetailBarangMasuk::class, 'id_masuk', 'id_masuk');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'id_supplier', 'id_supplier');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function pemeriksaan()
    {
        return $this->belongsTo(PemeriksaanBarang::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }
}
