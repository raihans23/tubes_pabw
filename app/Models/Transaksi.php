<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $primaryKey = 'id_transaksi';

    public $timestamps = false;

    protected $fillable = [
        'kode_transaksi', 'id_user', 'tanggal', 'total',
        'metode_pembayaran', 'status', 'uang_diterima', 'kembalian',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'uang_diterima' => 'decimal:2',
        'kembalian' => 'decimal:2',
        'tanggal' => 'datetime',
    ];

    public const STATUS_SELESAI = 'SELESAI';
    public const STATUS_DIPROSES = 'DIPROSES';
    public const STATUS_REFUND = 'REFUND';

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function items()
    {
        return $this->hasMany(DetailTransaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function pembayaran()
    {
        return $this->hasMany(TransaksiPembayaran::class, 'id_transaksi', 'id_transaksi');
    }

    public function scopeMilik($query, int $userId)
    {
        return $query->where('id_user', $userId);
    }

    public function isSelesai(): bool
    {
        return strtoupper((string) $this->status) === self::STATUS_SELESAI;
    }
}
