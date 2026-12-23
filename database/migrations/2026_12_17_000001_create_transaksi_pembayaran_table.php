<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel transaksi_pembayaran melengkapi tabel `transaksi` yang sudah ada.
 *
 * Tabel `transaksi` hanya menyimpan satu metode pembayaran (kolom
 * metode_pembayaran, uang_diterima, kembalian). Agar Transaction Payments API
 * dapat melakukan CRUD pembayaran (termasuk pembayaran terpisah / split),
 * dibuat tabel baru `transaksi_pembayaran` (bukan duplikat tabel yang ada).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transaksi_pembayaran')) {
            Schema::create('transaksi_pembayaran', function (Blueprint $table) {
                $table->increments('id_pembayaran');
                // id_transaksi pada tabel `transaksi` bertipe INT(11) signed.
                $table->integer('id_transaksi');
                $table->string('metode_pembayaran', 50)->default('TUNAI');
                $table->decimal('jumlah', 15, 2)->default(0);
                $table->decimal('uang_diterima', 15, 2)->default(0);
                $table->decimal('kembalian', 15, 2)->default(0);
                $table->enum('status', ['BERHASIL', 'DIBATALKAN'])->default('BERHASIL');
                $table->string('referensi', 100)->nullable();
                $table->text('catatan')->nullable();
                $table->dateTime('tanggal_bayar')->useCurrent();
                $table->timestamps();

                $table->index('id_transaksi', 'idx_pembayaran_transaksi');
                $table->foreign('id_transaksi', 'fk_pembayaran_transaksi')
                    ->references('id_transaksi')->on('transaksi')
                    ->cascadeOnDelete()->cascadeOnUpdate();
            });
        }

        $this->backfillExistingTransactions();
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_pembayaran');
    }

    /**
     * Transaksi lama (yang sudah ada di database) belum memiliki baris pembayaran.
     * Data pembayaran pada tabel `transaksi` disalin agar Transaction Payments API
     * konsisten dengan riwayat transaksi yang sudah tercatat.
     */
    private function backfillExistingTransactions(): void
    {
        $existing = DB::table('transaksi_pembayaran')->count();
        if ($existing > 0) {
            return;
        }

        DB::table('transaksi')->orderBy('id_transaksi')->chunk(200, function ($rows) {
            $insert = [];
            foreach ($rows as $row) {
                $total = (float) $row->total;
                if ($total <= 0) {
                    continue;
                }
                $method = strtoupper((string) ($row->metode_pembayaran ?: 'TUNAI'));
                $received = (float) $row->uang_diterima > 0 ? (float) $row->uang_diterima : $total;
                $insert[] = [
                    'id_transaksi' => (int) $row->id_transaksi,
                    'metode_pembayaran' => $method,
                    'jumlah' => $total,
                    'uang_diterima' => $received,
                    'kembalian' => max(0, round($received - $total, 2)),
                    'status' => 'BERHASIL',
                    'referensi' => null,
                    'catatan' => 'Migrasi data pembayaran transaksi lama',
                    'tanggal_bayar' => $row->tanggal ?: now(),
                    'created_at' => $row->tanggal ?: now(),
                    'updated_at' => $row->tanggal ?: now(),
                ];
            }

            if ($insert !== []) {
                DB::table('transaksi_pembayaran')->insert($insert);
            }
        });
    }
};
