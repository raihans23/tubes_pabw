<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\DistribusiStok;
use App\Models\RiwayatStok;
use App\Models\StokBarang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Logika mutasi stok untuk modul Admin (barang masuk, barang keluar, distribusi).
 *
 * Semua perubahan stok:
 *   - dijalankan di dalam DB::transaction
 *   - mengunci baris stok dengan lockForUpdate()
 *   - mencatat jejak ke tabel `riwayat_stok`
 *   - menolak stok menjadi negatif
 */
class StockService
{
    public const LOKASI = ['GUDANG', 'KASIR'];

    // ------------------------------------------------------------ BARANG MASUK

    public function createIncoming(array $data, int $userId): BarangMasuk
    {
        return DB::transaction(function () use ($data, $userId) {
            $doc = BarangMasuk::create([
                'kode_masuk' => $this->kode('BM'),
                'tanggal_masuk' => $data['tanggal_masuk'] ?? now(),
                'id_supplier' => $data['id_supplier'],
                'id_user' => $userId,
                'catatan' => $data['catatan'] ?? null,
                'id_pemeriksaan' => null,
            ]);

            $this->applyIncomingItems($doc, $data['items'], $userId);

            return $doc->fresh(['details.barang', 'supplier', 'user']);
        });
    }

    public function updateIncoming(BarangMasuk $doc, array $data, int $userId): BarangMasuk
    {
        return DB::transaction(function () use ($doc, $data, $userId) {
            $doc = BarangMasuk::whereKey($doc->id_masuk)->lockForUpdate()->firstOrFail();

            if ($doc->id_pemeriksaan !== null) {
                throw ValidationException::withMessages([
                    'barang_masuk' => 'Barang masuk yang berasal dari pemeriksaan pemesanan tidak dapat diubah.',
                ]);
            }

            $this->reverseIncomingItems($doc, $userId);
            $doc->details()->delete();

            $doc->update([
                'tanggal_masuk' => $data['tanggal_masuk'] ?? $doc->tanggal_masuk,
                'id_supplier' => $data['id_supplier'] ?? $doc->id_supplier,
                'catatan' => array_key_exists('catatan', $data) ? $data['catatan'] : $doc->catatan,
            ]);

            $this->applyIncomingItems($doc, $data['items'], $userId);

            return $doc->fresh(['details.barang', 'supplier', 'user']);
        });
    }

    public function deleteIncoming(BarangMasuk $doc, int $userId): void
    {
        DB::transaction(function () use ($doc, $userId) {
            $doc = BarangMasuk::whereKey($doc->id_masuk)->lockForUpdate()->firstOrFail();

            if ($doc->id_pemeriksaan !== null) {
                throw ValidationException::withMessages([
                    'barang_masuk' => 'Barang masuk yang berasal dari pemeriksaan pemesanan tidak dapat dihapus.',
                ]);
            }

            $this->reverseIncomingItems($doc, $userId);
            $doc->details()->delete();
            $doc->delete();
        });
    }

    private function applyIncomingItems(BarangMasuk $doc, array $items, int $userId): void
    {
        foreach ($items as $item) {
            $this->assertBarang((int) $item['id_barang']);

            $doc->details()->create([
                'id_barang' => (int) $item['id_barang'],
                'jumlah' => (int) $item['jumlah'],
                'harga_beli' => $item['harga_beli'] ?? 0,
                'id_detail_pemesanan' => null,
            ]);

            $this->changeStock(
                (int) $item['id_barang'],
                'GUDANG',
                (int) $item['jumlah'],
                $userId,
                'BARANG_MASUK',
                'barang_masuk',
                (int) $doc->id_masuk,
                'Penerimaan barang, kode '.$doc->kode_masuk
            );
        }
    }

    private function reverseIncomingItems(BarangMasuk $doc, int $userId): void
    {
        foreach ($doc->details()->get() as $detail) {
            $this->changeStock(
                (int) $detail->id_barang,
                'GUDANG',
                -(int) $detail->jumlah,
                $userId,
                'PENYESUAIAN',
                'barang_masuk',
                (int) $doc->id_masuk,
                'Pembatalan/perubahan barang masuk, kode '.$doc->kode_masuk
            );
        }
    }

    // ----------------------------------------------------------- BARANG KELUAR

    public function createOutgoing(array $data, int $userId): BarangKeluar
    {
        return DB::transaction(function () use ($data, $userId) {
            $doc = BarangKeluar::create([
                'kode_keluar' => $this->kode('BKL'),
                'tanggal_keluar' => $data['tanggal_keluar'] ?? now(),
                'id_user' => $userId,
                'lokasi_stok' => $data['lokasi_stok'],
                'alasan' => $data['alasan'] ?? null,
            ]);

            $this->applyOutgoingItems($doc, $data['items'], $userId);

            return $doc->fresh(['details.barang', 'user']);
        });
    }

    public function updateOutgoing(BarangKeluar $doc, array $data, int $userId): BarangKeluar
    {
        return DB::transaction(function () use ($doc, $data, $userId) {
            $doc = BarangKeluar::whereKey($doc->id_keluar)->lockForUpdate()->firstOrFail();

            $this->reverseOutgoingItems($doc, $userId);
            $doc->details()->delete();

            $doc->update([
                'tanggal_keluar' => $data['tanggal_keluar'] ?? $doc->tanggal_keluar,
                'lokasi_stok' => $data['lokasi_stok'] ?? $doc->lokasi_stok,
                'alasan' => array_key_exists('alasan', $data) ? $data['alasan'] : $doc->alasan,
            ]);

            $this->applyOutgoingItems($doc, $data['items'], $userId);

            return $doc->fresh(['details.barang', 'user']);
        });
    }

    public function deleteOutgoing(BarangKeluar $doc, int $userId): void
    {
        DB::transaction(function () use ($doc, $userId) {
            $doc = BarangKeluar::whereKey($doc->id_keluar)->lockForUpdate()->firstOrFail();

            $this->reverseOutgoingItems($doc, $userId);
            $doc->details()->delete();
            $doc->delete();
        });
    }

    private function applyOutgoingItems(BarangKeluar $doc, array $items, int $userId): void
    {
        foreach ($items as $item) {
            $this->assertBarang((int) $item['id_barang']);

            $doc->details()->create([
                'id_barang' => (int) $item['id_barang'],
                'jumlah' => (int) $item['jumlah'],
            ]);

            $this->changeStock(
                (int) $item['id_barang'],
                $doc->lokasi_stok,
                -(int) $item['jumlah'],
                $userId,
                'BARANG_KELUAR',
                'barang_keluar',
                (int) $doc->id_keluar,
                $doc->alasan ?: 'Barang keluar, kode '.$doc->kode_keluar
            );
        }
    }

    private function reverseOutgoingItems(BarangKeluar $doc, int $userId): void
    {
        foreach ($doc->details()->get() as $detail) {
            $this->changeStock(
                (int) $detail->id_barang,
                $doc->lokasi_stok,
                (int) $detail->jumlah,
                $userId,
                'PENYESUAIAN',
                'barang_keluar',
                (int) $doc->id_keluar,
                'Pembatalan/perubahan barang keluar, kode '.$doc->kode_keluar
            );
        }
    }

    // ---------------------------------------------------------- DISTRIBUSI STOK

    public function createDistribution(array $data, int $userId): DistribusiStok
    {
        return DB::transaction(function () use ($data, $userId) {
            $doc = DistribusiStok::create([
                'kode_distribusi' => $this->kode('DST'),
                'tanggal_distribusi' => $data['tanggal_distribusi'] ?? now(),
                'id_user' => $userId,
                'catatan' => $data['catatan'] ?? null,
            ]);

            $this->applyDistributionItems($doc, $data['items'], $userId);

            return $doc->fresh(['details.barang', 'user']);
        });
    }

    public function updateDistribution(DistribusiStok $doc, array $data, int $userId): DistribusiStok
    {
        return DB::transaction(function () use ($doc, $data, $userId) {
            $doc = DistribusiStok::whereKey($doc->id_distribusi)->lockForUpdate()->firstOrFail();

            $this->reverseDistributionItems($doc, $userId);
            $doc->details()->delete();

            $doc->update([
                'tanggal_distribusi' => $data['tanggal_distribusi'] ?? $doc->tanggal_distribusi,
                'catatan' => array_key_exists('catatan', $data) ? $data['catatan'] : $doc->catatan,
            ]);

            $this->applyDistributionItems($doc, $data['items'], $userId);

            return $doc->fresh(['details.barang', 'user']);
        });
    }

    public function deleteDistribution(DistribusiStok $doc, int $userId): void
    {
        DB::transaction(function () use ($doc, $userId) {
            $doc = DistribusiStok::whereKey($doc->id_distribusi)->lockForUpdate()->firstOrFail();

            $this->reverseDistributionItems($doc, $userId);
            $doc->details()->delete();
            $doc->delete();
        });
    }

    private function applyDistributionItems(DistribusiStok $doc, array $items, int $userId): void
    {
        foreach ($items as $item) {
            $this->assertBarang((int) $item['id_barang']);

            $doc->details()->create([
                'id_barang' => (int) $item['id_barang'],
                'jumlah' => (int) $item['jumlah'],
            ]);

            $this->changeStock(
                (int) $item['id_barang'], 'GUDANG', -(int) $item['jumlah'], $userId,
                'DISTRIBUSI', 'distribusi_stok', (int) $doc->id_distribusi,
                'Distribusi ke stok kasir, kode '.$doc->kode_distribusi
            );

            $this->changeStock(
                (int) $item['id_barang'], 'KASIR', (int) $item['jumlah'], $userId,
                'DISTRIBUSI', 'distribusi_stok', (int) $doc->id_distribusi,
                'Penerimaan distribusi dari gudang, kode '.$doc->kode_distribusi
            );
        }
    }

    private function reverseDistributionItems(DistribusiStok $doc, int $userId): void
    {
        foreach ($doc->details()->get() as $detail) {
            $this->changeStock(
                (int) $detail->id_barang, 'KASIR', -(int) $detail->jumlah, $userId,
                'PENYESUAIAN', 'distribusi_stok', (int) $doc->id_distribusi,
                'Pembatalan distribusi, kode '.$doc->kode_distribusi
            );

            $this->changeStock(
                (int) $detail->id_barang, 'GUDANG', (int) $detail->jumlah, $userId,
                'PENYESUAIAN', 'distribusi_stok', (int) $doc->id_distribusi,
                'Pembatalan distribusi, kode '.$doc->kode_distribusi
            );
        }
    }

    // ------------------------------------------------------------------ HELPER

    /**
     * Ubah stok satu barang pada satu lokasi dan catat ke riwayat_stok.
     *
     * @return array{sebelum:int, sesudah:int}
     */
    public function changeStock(
        int $barangId,
        string $lokasi,
        int $delta,
        int $userId,
        string $jenis,
        string $referensiTabel,
        int $referensiId,
        ?string $keterangan = null
    ): array {
        $row = StokBarang::where('id_barang', $barangId)
            ->where('lokasi_stok', $lokasi)
            ->lockForUpdate()
            ->first();

        $sebelum = (int) ($row->jumlah_stok ?? 0);
        $sesudah = $sebelum + $delta;

        if ($sesudah < 0) {
            $nama = Barang::where('id_barang', $barangId)->value('nama_barang') ?? $barangId;
            throw ValidationException::withMessages([
                'items' => "Stok {$lokasi} untuk {$nama} tidak mencukupi. Tersedia {$sebelum} unit.",
            ]);
        }

        if ($row) {
            $row->update(['jumlah_stok' => $sesudah]);
        } else {
            if ($delta < 0) {
                throw ValidationException::withMessages([
                    'items' => 'Stok pada lokasi tersebut belum tersedia.',
                ]);
            }
            StokBarang::create([
                'id_barang' => $barangId,
                'lokasi_stok' => $lokasi,
                'jumlah_stok' => $sesudah,
            ]);
        }

        RiwayatStok::create([
            'id_barang' => $barangId,
            'id_user' => $userId,
            'jenis' => $jenis,
            'lokasi' => $lokasi,
            'jumlah' => abs($delta),
            'stok_sebelum' => $sebelum,
            'stok_sesudah' => $sesudah,
            'referensi_tabel' => $referensiTabel,
            'referensi_id' => $referensiId,
            'keterangan' => $keterangan,
            'tanggal' => now(),
        ]);

        return ['sebelum' => $sebelum, 'sesudah' => $sesudah];
    }

    public function assertBarang(int $barangId): Barang
    {
        $barang = Barang::where('id_barang', $barangId)->first();
        if (!$barang) {
            throw ValidationException::withMessages(['items' => "Barang #{$barangId} tidak ditemukan."]);
        }

        return $barang;
    }

    public function kode(string $prefix): string
    {
        return $prefix.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
    }
}
