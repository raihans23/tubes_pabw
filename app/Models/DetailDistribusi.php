<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailDistribusi extends Model
{
    protected $table = 'detail_distribusi';

    protected $primaryKey = 'id_detail_distribusi';

    public $timestamps = false;

    protected $fillable = ['id_distribusi', 'id_barang', 'jumlah'];

    protected $casts = ['jumlah' => 'integer'];

    public function distribusi()
    {
        return $this->belongsTo(DistribusiStok::class, 'id_distribusi', 'id_distribusi');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }
}
