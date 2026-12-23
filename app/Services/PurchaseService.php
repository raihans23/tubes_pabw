<?php

namespace App\Services;

use App\Models\BarangMasuk;
use App\Models\DetailPemesanan;
use App\Models\PemeriksaanBarang;
use App\Models\Pemesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Logika pemesanan supplier (PO) + pemeriksaan barang datang untuk modul Admin.
 *
 * Status pemesanan: DRAFT -> DIPESAN -> DITERIMA | DIBATALKAN
 *   - Hanya DIPESAN yang dapat diperiksa.
 *   - Pemeriksaan membuat `pemeriksaan_barang` + `barang_masuk` dan menambah
 *     stok GUDANG untuk barang yang layak (tercatat di `riwayat_stok`).
 */
class PurchaseService
{
    public function __construct(private readonly StockService $stock)
    {
    }

    public function create(array $data, int $userId): Pemesanan
    {
        return DB::transaction(function () use ($data, $userId) {
            $po = Pemesanan::create([
                'kode_pemesanan' => $this->kode(),
                'tanggal_pesan' => $data['tanggal_pesan'] ?? now(),
                'id_supplier' => $data['id_supplier'],
                'id_user' => $userId,
                'status' => 'DIPESAN',
                'catatan' => $data['catatan'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $this->stock->assertBarang((int) $item['id_barang']);
                $po->details()->create([
                    'id_barang' => (int) $item['id_barang'],
                    'jumlah_pesan' => (int) $item['jumlah_pesan'],
                    'harga_pesan' => $item['harga_pesan'],
                    'jumlah_diperiksa' => 0,
                    'jumlah_layak' => 0,
                    'jumlah_tidak_layak' => 0,
                    'catatan_pemeriksaan' => null,
                ]);
            }

            return $po->fresh(['details.barang', 'supplier', 'user']);
        });
    }

    public function update(Pemesanan $po, array $data): Pemesanan
    {
        return DB::transaction(function () use ($po, $data) {
            $po = Pemesanan::whereKey($po->id_pemesanan)->lockForUpdate()->firstOrFail();

            if ($po->status !== 'DIPESAN') {
                throw ValidationException::withMessages([
                    'pemesanan' => 'Pemesanan berstatus '.$po->status.' tidak dapat diubah. Hanya DIPESAN yang dapat diubah.',
                ]);
            }

            $po->update([
                'id_supplier' => $data['id_supplier'] ?? $po->id_supplier,
                'catatan' => array_key_exists('catatan', $data) ? $data['catatan'] : $po->catatan,
                'tanggal_pesan' => $data['tanggal_pesan'] ?? $po->tanggal_pesan,
            ]);

            if (!empty($data['items'])) {
                $po->details()->delete();
                foreach ($data['items'] as $item) {
                    $this->stock->assertBarang((int) $item['id_barang']);
                    $po->details()->create([
                        'id_barang' => (int) $item['id_barang'],
                        'jumlah_pesan' => (int) $item['jumlah_pesan'],
                        'harga_pesan' => $item['harga_pesan'],
                        'jumlah_diperiksa' => 0,
                        'jumlah_layak' => 0,
                        'jumlah_tidak_layak' => 0,
                        'catatan_pemeriksaan' => null,
                    ]);
                }
            }

            return $po->fresh(['details.barang', 'supplier', 'user']);
        });
    }

    public function delete(Pemesanan $po): void
    {
        DB::transaction(function () use ($po) {
            $po = Pemesanan::whereKey($po->id_pemesanan)->lockForUpdate()->firstOrFail();

            if ($po->status === 'DITERIMA') {
                throw ValidationException::withMessages([
                    'pemesanan' => 'Pemesanan yang sudah DITERIMA tidak dapat dihapus.',
                ]);
            }

            $po->details()->delete();
            $po->delete();
        });
    }

    /**
     * Periksa barang datang: hitung layak/tidak layak, buat barang masuk,
     * dan tambahkan stok GUDANG untuk barang layak.
     */
    public function inspect(Pemesanan $po, array $data, int $userId): Pemesanan
    {
        return DB::transaction(function () use ($po, $data, $userId) {
            $po = Pemesanan::whereKey($po->id_pemesanan)->lockForUpdate()->firstOrFail();

            if ($po->status !== 'DIPESAN') {
                throw ValidationException::withMessages([
                    'pemesanan' => 'Hanya pemesanan berstatus DIPESAN yang dapat diperiksa.',
                ]);
            }

            if (PemeriksaanBarang::where('id_pemesanan', $po->id_pemesanan)->exists()) {
                throw ValidationException::withMessages([
                    'pemesanan' => 'Pemesanan ini sudah pernah diperiksa.',
                ]);
            }

            $details = $po->details()->get();
            if ($details->isEmpty()) {
                throw ValidationException::withMessages(['pemesanan' => 'Pemesanan belum memiliki detail barang.']);
            }

            $pemeriksaan = PemeriksaanBarang::create([
                'id_pemesanan' => $po->id_pemesanan,
                'id_user' => $userId,
                'tanggal_pemeriksaan' => now(),
                'catatan' => $data['catatan'] ?? null,
            ]);

            $barangMasuk = BarangMasuk::create([
                'kode_masuk' => $this->stock->kode('BM'),
                'tanggal_masuk' => now(),
                'id_supplier' => $po->id_supplier,
                'id_user' => $userId,
                'catatan' => $data['catatan'] ?? 'Penerimaan dari pemesanan '.$po->kode_pemesanan,
                'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
            ]);

            foreach ($details as $detail) {
                $input = $data['items'][$detail->id_detail_pemesanan] ?? null;
                if (!$input) {
                    throw ValidationException::withMessages([
                        'items' => 'Data pemeriksaan setiap barang harus diisi.',
                    ]);
                }

                $diperiksa = (int) $input['jumlah_diperiksa'];
                $layak = (int) $input['jumlah_layak'];

                if ($diperiksa > (int) $detail->jumlah_pesan || $layak > $diperiksa) {
                    throw ValidationException::withMessages([
                        'items' => 'Jumlah diperiksa tidak boleh melebihi jumlah pesan dan jumlah layak tidak boleh melebihi jumlah diperiksa.',
                    ]);
                }

                $detail->update([
                    'jumlah_diperiksa' => $diperiksa,
                    'jumlah_layak' => $layak,
                    'jumlah_tidak_layak' => $diperiksa - $layak,
                    'catatan_pemeriksaan' => $input['catatan_pemeriksaan'] ?? null,
                ]);

                if ($layak > 0) {
                    $barangMasuk->details()->create([
                        'id_barang' => $detail->id_barang,
                        'jumlah' => $layak,
                        'harga_beli' => $detail->harga_pesan,
                        'id_detail_pemesanan' => $detail->id_detail_pemesanan,
                    ]);

                    $this->stock->changeStock(
                        (int) $detail->id_barang, 'GUDANG', $layak, $userId,
                        'BARANG_MASUK', 'barang_masuk', (int) $barangMasuk->id_masuk,
                        'Penerimaan dari pemesanan '.$po->kode_pemesanan
                    );
                }
            }

            $po->update(['status' => 'DITERIMA']);

            DB::table('notifikasi')->insert([
                'id_user' => null,
                'judul' => 'Pemeriksaan Barang Selesai',
                'pesan' => 'Pemesanan '.$po->kode_pemesanan.' sudah diperiksa dan barang layak masuk ke stok gudang.',
                'kategori' => 'BARANG_MASUK',
                'tanggal' => now(),
                'status' => 'BELUM_DIBACA',
            ]);

            return $po->fresh(['details.barang', 'supplier', 'user', 'pemeriksaan']);
        });
    }

    /**
     * Batalkan pemesanan (hanya yang belum DITERIMA).
     */
    public function cancel(Pemesanan $po): Pemesanan
    {
        return DB::transaction(function () use ($po) {
            $po = Pemesanan::whereKey($po->id_pemesanan)->lockForUpdate()->firstOrFail();

            if ($po->status === 'DITERIMA') {
                throw ValidationException::withMessages([
                    'pemesanan' => 'Pemesanan yang sudah DITERIMA tidak dapat dibatalkan.',
                ]);
            }

            $po->update(['status' => 'DIBATALKAN']);

            return $po->fresh(['details.barang', 'supplier', 'user']);
        });
    }

    private function kode(): string
    {
        return 'PO-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
    }
}
