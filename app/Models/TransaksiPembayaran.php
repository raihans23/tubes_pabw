<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiPembayaran extends Model
{
    protected $table = 'transaksi_pembayaran';

    protected $primaryKey = 'id_pembayaran';

    public $timestamps = true;

    protected $fillable = [
        'id_transaksi', 'metode_pembayaran', 'jumlah', 'uang_diterima',
        'kembalian', 'status', 'referensi', 'catatan', 'tanggal_bayar',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
        'uang_diterima' => 'decimal:2',
        'kembalian' => 'decimal:2',
        'tanggal_bayar' => 'datetime',
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }
}
