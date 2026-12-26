<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\RiwayatStok;
use App\Models\StokBarang;
use App\Models\Transaksi;
use App\Models\TransaksiPembayaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Satu sumber logika transaksi POS (dipakai oleh API dan halaman Kasir).
 *
 * Alur status:
 *   DIPROSES  -> transaksi masih draft, stok KASIR belum dikurangi.
 *   SELESAI   -> pembayaran menutup total, stok KASIR dikurangi, tidak boleh dihapus permanen.
 *   REFUND    -> transaksi dibatalkan, stok KASIR dikembalikan (bila sebelumnya SELESAI).
 */
class TransactionService
{
    public const METODE = ['TUNAI', 'QRIS', 'DEBIT', 'KREDIT', 'TRANSFER'];

    /**
     * Buat transaksi draft (status DIPROSES, total 0) milik kasir.
     */
    public function createDraft(int $userId, array $attributes = []): Transaksi
    {
        return DB::transaction(function () use ($userId, $attributes) {
            return Transaksi::create([
                'kode_transaksi' => $this->generateKode(),
                'id_user' => $userId,
                'tanggal' => $attributes['tanggal'] ?? now(),
                'total' => 0,
                'metode_pembayaran' => $attributes['metode_pembayaran'] ?? null,
                'status' => Transaksi::STATUS_DIPROSES,
                'uang_diterima' => 0,
                'kembalian' => 0,
            ]);
        });
    }

    /**
     * Tambah detail barang ke transaksi. Harga & subtotal dihitung sistem.
     */
    public function addItem(Transaksi $transaksi, array $data): DetailTransaksi
    {
        $this->assertDraft($transaksi);

        return DB::transaction(function () use ($transaksi, $data) {
            $transaksi = $this->lockTransaksi($transaksi);

            $barang = Barang::where('id_barang', (int) $data['id_barang'])->first();
            if (!$barang || strtoupper((string) $barang->status) !== 'AKTIF') {
                throw ValidationException::withMessages(['id_barang' => 'Barang tidak ditemukan atau tidak aktif.']);
            }

            $exists = $transaksi->items()->where('id_barang', $barang->id_barang)->exists();
            if ($exists) {
                throw ValidationException::withMessages([
                    'id_barang' => 'Barang sudah ada pada transaksi ini. Gunakan update untuk mengubah jumlah.',
                ]);
            }

            $qty = (int) $data['qty'];
            $harga = isset($data['harga']) ? (float) $data['harga'] : (float) $barang->harga_jual;
            if ($harga < 0) {
                throw ValidationException::withMessages(['harga' => 'Harga tidak boleh negatif.']);
            }

            $this->assertStokTersedia($transaksi, $barang->id_barang, $qty);

            $item = $transaksi->items()->create([
                'id_barang' => $barang->id_barang,
                'qty' => $qty,
                'harga' => $harga,
                'harga_modal' => $barang->harga_modal,
                'subtotal' => round($harga * $qty, 2),
            ]);

            $this->recalculate($transaksi);

            return $item->fresh();
        });
    }

    /**
     * Ubah jumlah / harga satu detail barang, lalu hitung ulang total transaksi.
     */
    public function updateItem(Transaksi $transaksi, DetailTransaksi $item, array $data): DetailTransaksi
    {
        $this->assertDraft($transaksi);

        return DB::transaction(function () use ($transaksi, $item, $data) {
            $transaksi = $this->lockTransaksi($transaksi);
            $item = $transaksi->items()->whereKey($item->id_detail)->lockForUpdate()->firstOrFail();

            $qty = isset($data['qty']) ? (int) $data['qty'] : (int) $item->qty;
            $harga = isset($data['harga']) ? (float) $data['harga'] : (float) $item->harga;
            if ($harga < 0) {
                throw ValidationException::withMessages(['harga' => 'Harga tidak boleh negatif.']);
            }

            $this->assertStokTersedia($transaksi, (int) $item->id_barang, $qty, (int) $item->id_detail);

            $item->update([
                'qty' => $qty,
                'harga' => $harga,
                'subtotal' => round($harga * $qty, 2),
            ]);

            $this->recalculate($transaksi);

            return $item->fresh();
        });
    }

    /**
     * Hapus satu detail barang (hanya transaksi draft).
     */
    public function removeItem(Transaksi $transaksi, DetailTransaksi $item): void
    {
        $this->assertDraft($transaksi);

        DB::transaction(function () use ($transaksi, $item) {
            $transaksi = $this->lockTransaksi($transaksi);
            $transaksi->items()->whereKey($item->id_detail)->delete();
            $this->recalculate($transaksi);
        });
    }

    /**
     * Catat pembayaran. Bila total pembayaran menutup total transaksi,
     * transaksi difinalisasi (status SELESAI) dan stok kasir dikurangi.
     */
    public function addPayment(Transaksi $transaksi, array $data): TransaksiPembayaran
    {
        return DB::transaction(function () use ($transaksi, $data) {
            $transaksi = $this->lockTransaksi($transaksi);

            if (strtoupper((string) $transaksi->status) === Transaksi::STATUS_REFUND) {
                throw ValidationException::withMessages(['transaksi' => 'Transaksi sudah dibatalkan.']);
            }

            $total = (float) $transaksi->total;
            if ($total <= 0) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Transaksi belum memiliki detail barang, total belum dapat dibayar.',
                ]);
            }

            $sudahDibayar = (float) $transaksi->pembayaran()->where('status', 'BERHASIL')->sum('jumlah');
            $sisa = round($total - $sudahDibayar, 2);
            if ($sisa <= 0) {
                throw ValidationException::withMessages(['transaksi' => 'Transaksi ini sudah lunas.']);
            }

            $metode = strtoupper((string) ($data['metode_pembayaran'] ?? 'TUNAI'));
            $jumlah = isset($data['jumlah']) ? round((float) $data['jumlah'], 2) : $sisa;
            if ($jumlah <= 0) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah pembayaran harus lebih besar dari 0.']);
            }
            if ($jumlah > $sisa + 0.009) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah pembayaran melebihi sisa tagihan (sisa: '.$this->rupiah($sisa).').',
                ]);
            }

            $diterima = $this->hitungUangDiterima($metode, $jumlah, $data['uang_diterima'] ?? null);
            $kembalian = round(max(0, $diterima - $jumlah), 2);

            $pembayaran = $transaksi->pembayaran()->create([
                'metode_pembayaran' => $metode,
                'jumlah' => $jumlah,
                'uang_diterima' => $diterima,
                'kembalian' => $kembalian,
                'status' => 'BERHASIL',
                'referensi' => $data['referensi'] ?? null,
                'catatan' => $data['catatan'] ?? null,
                'tanggal_bayar' => now(),
            ]);

            $this->syncPembayaran($transaksi);

            $terbayar = round($sudahDibayar + $jumlah, 2);
            if ($terbayar + 0.009 >= $total) {
                $this->finalize($transaksi);
            }

            return $pembayaran->fresh();
        });
    }

    /**
     * Ubah pembayaran. Nominal hanya boleh diubah selama transaksi belum final.
     */
    public function updatePayment(Transaksi $transaksi, TransaksiPembayaran $pembayaran, array $data): TransaksiPembayaran
    {
        return DB::transaction(function () use ($transaksi, $pembayaran, $data) {
            $transaksi = $this->lockTransaksi($transaksi);
            $pembayaran = $transaksi->pembayaran()->whereKey($pembayaran->id_pembayaran)->lockForUpdate()->firstOrFail();

            if (strtoupper((string) $pembayaran->status) === 'DIBATALKAN') {
                throw ValidationException::withMessages(['pembayaran' => 'Pembayaran yang dibatalkan tidak dapat diubah.']);
            }

            $final = strtoupper((string) $transaksi->status) === Transaksi::STATUS_SELESAI;
            $ubahNominal = array_key_exists('jumlah', $data) || array_key_exists('uang_diterima', $data)
                || array_key_exists('metode_pembayaran', $data);

            if ($final && $ubahNominal) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Transaksi sudah SELESAI. Nominal pembayaran terkunci; batalkan transaksi terlebih dahulu.',
                ]);
            }

            $metode = strtoupper((string) ($data['metode_pembayaran'] ?? $pembayaran->metode_pembayaran));
            $jumlah = isset($data['jumlah']) ? round((float) $data['jumlah'], 2) : (float) $pembayaran->jumlah;

            if (!$final) {
                $lain = (float) $transaksi->pembayaran()
                    ->where('status', 'BERHASIL')
                    ->where('id_pembayaran', '!=', $pembayaran->id_pembayaran)
                    ->sum('jumlah');
                $sisa = round((float) $transaksi->total - $lain, 2);
                if ($jumlah <= 0) {
                    throw ValidationException::withMessages(['jumlah' => 'Jumlah pembayaran harus lebih besar dari 0.']);
                }
                if ($jumlah > $sisa + 0.009) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Jumlah pembayaran melebihi sisa tagihan (sisa: '.$this->rupiah($sisa).').',
                    ]);
                }
            }

            $diterimaInput = array_key_exists('uang_diterima', $data) ? $data['uang_diterima'] : null;
            $diterima = $this->hitungUangDiterima($metode, $jumlah, $diterimaInput ?? ($final ? (float) $pembayaran->uang_diterima : null));

            $pembayaran->update([
                'metode_pembayaran' => $metode,
                'jumlah' => $jumlah,
                'uang_diterima' => $diterima,
                'kembalian' => round(max(0, $diterima - $jumlah), 2),
                'referensi' => $data['referensi'] ?? $pembayaran->referensi,
                'catatan' => $data['catatan'] ?? $pembayaran->catatan,
            ]);

            $this->syncPembayaran($transaksi);

            if (!$final) {
                $terbayar = (float) $transaksi->pembayaran()->where('status', 'BERHASIL')->sum('jumlah');
                if ($terbayar + 0.009 >= (float) $transaksi->total) {
                    $this->finalize($transaksi);
                }
            }

            return $pembayaran->fresh();
        });
    }

    /**
     * Hapus pembayaran (hanya selama transaksi belum final).
     */
    public function removePayment(Transaksi $transaksi, TransaksiPembayaran $pembayaran): void
    {
        DB::transaction(function () use ($transaksi, $pembayaran) {
            $transaksi = $this->lockTransaksi($transaksi);

            if (strtoupper((string) $transaksi->status) === Transaksi::STATUS_SELESAI) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Transaksi sudah SELESAI. Pembayaran tidak dapat dihapus; batalkan transaksi terlebih dahulu.',
                ]);
            }

            $transaksi->pembayaran()->whereKey($pembayaran->id_pembayaran)->delete();
            $this->syncPembayaran($transaksi);
        });
    }

    /**
     * Finalisasi transaksi: status SELESAI + kurangi stok KASIR + catat riwayat stok.
     */
    public function finalize(Transaksi $transaksi): Transaksi
    {
        return DB::transaction(function () use ($transaksi) {
            $transaksi = $this->lockTransaksi($transaksi);

            if (strtoupper((string) $transaksi->status) === Transaksi::STATUS_SELESAI) {
                return $transaksi;
            }
            if (strtoupper((string) $transaksi->status) === Transaksi::STATUS_REFUND) {
                throw ValidationException::withMessages(['transaksi' => 'Transaksi yang dibatalkan tidak dapat difinalisasi.']);
            }

            $items = $transaksi->items()->lockForUpdate()->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['transaksi' => 'Transaksi belum memiliki detail barang.']);
            }

            $this->kurangiStokKasir($transaksi, $items->all());

            $transaksi->update(['status' => Transaksi::STATUS_SELESAI]);
            $this->syncPembayaran($transaksi);
            $this->notifyAdmins($transaksi);

            return $transaksi->fresh();
        });
    }

    /**
     * Pembatalan transaksi. Bila sudah SELESAI, stok kasir dikembalikan.
     */
    public function cancel(Transaksi $transaksi): Transaksi
    {
        return DB::transaction(function () use ($transaksi) {
            $transaksi = $this->lockTransaksi($transaksi);
            $status = strtoupper((string) $transaksi->status);

            if ($status === Transaksi::STATUS_REFUND) {
                throw ValidationException::withMessages(['transaksi' => 'Transaksi ini sudah dibatalkan.']);
            }

            if ($status === Transaksi::STATUS_SELESAI) {
                $this->kembalikanStokKasir($transaksi);
            }

            $transaksi->pembayaran()->where('status', 'BERHASIL')->update([
                'status' => 'DIBATALKAN',
                'kembalian' => 0,
                'updated_at' => now(),
            ]);

            $transaksi->update([
                'status' => Transaksi::STATUS_REFUND,
                'kembalian' => 0,
            ]);

            $this->notifyAdminsPembatalan($transaksi);

            return $transaksi->fresh();
        });
    }

    /**
     * Hapus transaksi draft (permanen). Transaksi SELESAI/REFUND ditolak.
     */
    public function deleteDraft(Transaksi $transaksi): void
    {
        DB::transaction(function () use ($transaksi) {
            $transaksi = $this->lockTransaksi($transaksi);
            $status = strtoupper((string) $transaksi->status);

            if ($status !== Transaksi::STATUS_DIPROSES) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Transaksi berstatus '.$status.' tidak dapat dihapus permanen. Gunakan pembatalan transaksi.',
                ]);
            }

            $transaksi->items()->delete();
            $transaksi->pembayaran()->delete();
            $transaksi->delete();
        });
    }

    /**
     * Hitung ulang total transaksi dari detail barang.
     */
    public function recalculate(Transaksi $transaksi): Transaksi
    {
        $total = round((float) $transaksi->items()->sum('subtotal'), 2);
        $transaksi->update(['total' => $total]);

        return $this->syncPembayaran($transaksi);
    }

    /**
     * Selaraskan kolom pembayaran pada header transaksi dengan rincian pembayaran.
     */
    public function syncPembayaran(Transaksi $transaksi): Transaksi
    {
        $pembayaran = $transaksi->pembayaran()->where('status', 'BERHASIL')->get();
        if ($pembayaran->isEmpty()) {
            return $transaksi;
        }

        $transaksi->update([
            'metode_pembayaran' => $pembayaran->pluck('metode_pembayaran')->unique()->implode(', '),
            'uang_diterima' => round((float) $pembayaran->sum('uang_diterima'), 2),
            'kembalian' => round((float) $pembayaran->sum('kembalian'), 2),
        ]);

        return $transaksi->fresh();
    }

    /**
     * Alur POS lengkap: draft -> detail barang -> pembayaran -> finalisasi.
     */
    public function checkout(int $userId, array $data): Transaksi
    {
        return DB::transaction(function () use ($userId, $data) {
            $transaksi = $this->createDraft($userId);

            foreach ($data['items'] ?? [] as $item) {
                $this->addItem($transaksi, $item);
            }

            $transaksi->refresh();

            if (!empty($data['pembayaran'])) {
                $this->addPayment($transaksi, $data['pembayaran']);
            } elseif (!empty($data['metode_pembayaran'])) {
                $this->addPayment($transaksi, [
                    'metode_pembayaran' => $data['metode_pembayaran'],
                    'uang_diterima' => $data['uang_diterima'] ?? null,
                ]);
            }

            return $transaksi->fresh();
        });
    }

    /**
     * Draft transaksi aktif milik kasir (untuk halaman POS).
     */
    public function draftAktif(int $userId): ?Transaksi
    {
        return Transaksi::where('id_user', $userId)
            ->where('status', Transaksi::STATUS_DIPROSES)
            ->with(['items.barang'])
            ->orderByDesc('id_transaksi')
            ->first();
    }

    public function assertDraft(Transaksi $transaksi): void
    {
        $status = strtoupper((string) $transaksi->status);
        if ($status !== Transaksi::STATUS_DIPROSES) {
            throw ValidationException::withMessages([
                'transaksi' => 'Transaksi berstatus '.$status.' tidak dapat diubah. Hanya transaksi DIPROSES yang dapat diubah.',
            ]);
        }
    }

    // ---------------------------------------------------------------- internal

    private function lockTransaksi(Transaksi $transaksi): Transaksi
    {
        return Transaksi::whereKey($transaksi->id_transaksi)->lockForUpdate()->firstOrFail();
    }

    private function hitungUangDiterima(string $metode, float $jumlah, mixed $input): float
    {
        if ($metode !== 'TUNAI') {
            return round($jumlah, 2);
        }

        if ($input === null || $input === '') {
            throw ValidationException::withMessages([
                'uang_diterima' => 'Uang diterima wajib diisi untuk pembayaran TUNAI.',
            ]);
        }

        $diterima = round((float) $input, 2);
        if ($diterima < $jumlah - 0.009) {
            throw ValidationException::withMessages([
                'uang_diterima' => 'Uang diterima ('.$this->rupiah($diterima).') kurang dari jumlah pembayaran ('.$this->rupiah($jumlah).').',
            ]);
        }

        return $diterima;
    }

    private function assertStokTersedia(Transaksi $transaksi, int $barangId, int $qty, ?int $kecualiDetailId = null): void
    {
        if ($qty < 1) {
            throw ValidationException::withMessages(['qty' => 'Jumlah minimal 1.']);
        }

        $stok = StokBarang::where('id_barang', $barangId)->where('lokasi_stok', 'KASIR')->value('jumlah_stok');
        $tersedia = (int) ($stok ?? 0);

        // Qty barang yang sama pada transaksi ini (selain baris yang sedang diubah)
        // sudah "memesan" stok, jadi harus diperhitungkan.
        $terpakaiLain = (int) $transaksi->items()
            ->where('id_barang', $barangId)
            ->when($kecualiDetailId, fn ($q) => $q->where('id_detail', '!=', $kecualiDetailId))
            ->sum('qty');

        $sisa = $tersedia - $terpakaiLain;
        if ($qty > $sisa) {
            $nama = Barang::where('id_barang', $barangId)->value('nama_barang') ?? 'Barang';
            throw ValidationException::withMessages([
                'qty' => "Stok kasir untuk {$nama} tidak mencukupi. Tersedia {$sisa} unit.",
            ]);
        }
    }

    /**
     * @param  array<int, DetailTransaksi>  $items
     */
    private function kurangiStokKasir(Transaksi $transaksi, array $items): void
    {
        $userId = (int) $transaksi->id_user;

        foreach ($items as $item) {
            $stok = StokBarang::where('id_barang', $item->id_barang)
                ->where('lokasi_stok', 'KASIR')
                ->lockForUpdate()
                ->first();

            if (!$stok) {
                $nama = Barang::where('id_barang', $item->id_barang)->value('nama_barang') ?? $item->id_barang;
                throw ValidationException::withMessages([
                    'stok' => "Stok KASIR untuk {$nama} belum tersedia.",
                ]);
            }

            $sebelum = (int) $stok->jumlah_stok;
            $sesudah = $sebelum - (int) $item->qty;
            if ($sesudah < 0) {
                $nama = Barang::where('id_barang', $item->id_barang)->value('nama_barang') ?? $item->id_barang;
                throw ValidationException::withMessages([
                    'stok' => "Stok KASIR untuk {$nama} tidak mencukupi. Tersedia {$sebelum} unit, dibutuhkan {$item->qty} unit.",
                ]);
            }

            $stok->update(['jumlah_stok' => $sesudah]);

            RiwayatStok::create([
                'id_barang' => $item->id_barang,
                'id_user' => $userId,
                'jenis' => 'PENJUALAN',
                'lokasi' => 'KASIR',
                'jumlah' => (int) $item->qty,
                'stok_sebelum' => $sebelum,
                'stok_sesudah' => $sesudah,
                'referensi_tabel' => 'transaksi',
                'referensi_id' => $transaksi->id_transaksi,
                'keterangan' => 'Penjualan melalui POS ('.$transaksi->kode_transaksi.')',
                'tanggal' => now(),
            ]);
        }
    }

    private function kembalikanStokKasir(Transaksi $transaksi): void
    {
        $userId = (int) $transaksi->id_user;

        foreach ($transaksi->items()->get() as $item) {
            $stok = StokBarang::where('id_barang', $item->id_barang)
                ->where('lokasi_stok', 'KASIR')
                ->lockForUpdate()
                ->first();

            if (!$stok) {
                $stok = StokBarang::create([
                    'id_barang' => $item->id_barang,
                    'lokasi_stok' => 'KASIR',
                    'jumlah_stok' => 0,
                ]);
            }

            $sebelum = (int) $stok->jumlah_stok;
            $sesudah = $sebelum + (int) $item->qty;
            $stok->update(['jumlah_stok' => $sesudah]);

            RiwayatStok::create([
                'id_barang' => $item->id_barang,
                'id_user' => $userId,
                'jenis' => 'PENYESUAIAN',
                'lokasi' => 'KASIR',
                'jumlah' => (int) $item->qty,
                'stok_sebelum' => $sebelum,
                'stok_sesudah' => $sesudah,
                'referensi_tabel' => 'transaksi',
                'referensi_id' => $transaksi->id_transaksi,
                'keterangan' => 'Pembatalan transaksi '.$transaksi->kode_transaksi,
                'tanggal' => now(),
            ]);
        }
    }

    private function notifyAdmins(Transaksi $transaksi): void
    {
        $transaksi->loadMissing('items');
        $jumlahUnit = (int) $transaksi->items->sum('qty');
        $jenis = $transaksi->items->count();

        foreach (DB::table('users')->where('role', 'admin')->pluck('id_user') as $adminId) {
            DB::table('notifikasi')->insert([
                'id_user' => $adminId,
                'judul' => 'Penjualan Berhasil',
                'pesan' => 'Transaksi '.$transaksi->kode_transaksi.' berhasil diselesaikan oleh Kasir. Total '
                    .$jenis.' jenis produk dengan jumlah '.$jumlahUnit.' unit. Total penjualan '.$this->rupiah((float) $transaksi->total),
                'kategori' => 'PENJUALAN',
                'tanggal' => now(),
                'status' => 'BELUM_DIBACA',
            ]);
        }
    }

    private function notifyAdminsPembatalan(Transaksi $transaksi): void
    {
        foreach (DB::table('users')->where('role', 'admin')->pluck('id_user') as $adminId) {
            DB::table('notifikasi')->insert([
                'id_user' => $adminId,
                'judul' => 'Transaksi Dibatalkan',
                'pesan' => 'Transaksi '.$transaksi->kode_transaksi.' dibatalkan. Total '.$this->rupiah((float) $transaksi->total).'.',
                'kategori' => 'PENJUALAN',
                'tanggal' => now(),
                'status' => 'BELUM_DIBACA',
            ]);
        }
    }

    private function generateKode(): string
    {
        return 'TRX-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6));
    }

    private function rupiah(float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
