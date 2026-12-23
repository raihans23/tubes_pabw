<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pemesanan extends Model
{
    protected $table = 'pemesanan';

    protected $primaryKey = 'id_pemesanan';

    public $timestamps = false;

    protected $fillable = ['kode_pemesanan', 'tanggal_pesan', 'id_supplier', 'id_user', 'status', 'catatan'];

    protected $casts = ['tanggal_pesan' => 'datetime'];

    public function details()
    {
        return $this->hasMany(DetailPemesanan::class, 'id_pemesanan', 'id_pemesanan');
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
        return $this->hasOne(PemeriksaanBarang::class, 'id_pemesanan', 'id_pemesanan');
    }
}
