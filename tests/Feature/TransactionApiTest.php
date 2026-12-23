<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\StokBarang;
use App\Models\Transaksi;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Uji integrasi tiga endpoint transaksi:
 *   - Transactions API
 *   - Transaction Items API
 *   - Transaction Payments API
 *
 * Skema dibuat manual (mengikuti database asli `basdat_tubes`) agar tes tidak
 * bergantung pada dump SQL MySQL.
 */
class TransactionApiTest extends TestCase
{
    private const KASIR_ID = 3;
    private const KASIR_LAIN_ID = 4;
    private const ADMIN_ID = 1;
    private const MANAGER_ID = 2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();
        $this->seedSchema();
    }

    private function createSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id_user');
            $table->string('nama', 100);
            $table->string('email', 150)->unique();
            $table->string('password', 255);
            $table->string('role', 20);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('kategori', function (Blueprint $table) {
            $table->increments('id_kategori');
            $table->string('nama_kategori', 100);
            $table->text('deskripsi')->nullable();
            $table->string('status', 20)->default('AKTIF');
            $table->string('foto', 255)->nullable();
        });

        Schema::create('supplier', function (Blueprint $table) {
            $table->increments('id_supplier');
            $table->string('nama_supplier', 100);
            $table->text('alamat')->nullable();
            $table->string('no_telp', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('status', 20)->default('AKTIF');
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->increments('id_barang');
            $table->string('nama_barang', 100);
            $table->string('sku', 50)->unique();
            $table->integer('id_kategori');
            $table->integer('id_supplier');
            $table->decimal('harga_modal', 12, 2)->default(0);
            $table->decimal('harga_jual', 12, 2);
            $table->string('foto', 255)->nullable();
            $table->string('status', 20)->default('AKTIF');
        });

        Schema::create('stok_barang', function (Blueprint $table) {
            $table->increments('id_stok');
            $table->integer('id_barang');
            $table->string('lokasi_stok', 20);
            $table->integer('jumlah_stok')->default(0);
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->increments('id_transaksi');
            $table->string('kode_transaksi', 50)->unique();
            $table->integer('id_user');
            $table->dateTime('tanggal')->nullable();
            $table->decimal('total', 12, 2)->default(0);
            $table->string('metode_pembayaran', 50)->nullable();
            $table->string('status', 20)->default('SELESAI');
            $table->decimal('uang_diterima', 15, 2)->default(0);
            $table->decimal('kembalian', 15, 2)->default(0);
        });

        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->increments('id_detail');
            $table->integer('id_transaksi');
            $table->integer('id_barang');
            $table->integer('qty');
            $table->decimal('harga', 12, 2);
            $table->decimal('harga_modal', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2);
        });

        Schema::create('riwayat_stok', function (Blueprint $table) {
            $table->increments('id_riwayat');
            $table->integer('id_barang');
            $table->integer('id_user');
            $table->string('jenis', 30);
            $table->string('lokasi', 20);
            $table->integer('jumlah');
            $table->integer('stok_sebelum');
            $table->integer('stok_sesudah');
            $table->string('referensi_tabel', 50)->nullable();
            $table->integer('referensi_id')->nullable();
            $table->text('keterangan')->nullable();
            $table->dateTime('tanggal')->nullable();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->increments('id_notifikasi');
            $table->integer('id_user')->nullable();
            $table->string('judul', 150);
            $table->text('pesan');
            $table->string('kategori', 50)->nullable();
            $table->dateTime('tanggal')->nullable();
            $table->string('status', 30)->default('BELUM_DIBACA');
        });

        // Tabel pembayaran yang dibuat oleh migration aplikasi.
        Schema::create('transaksi_pembayaran', function (Blueprint $table) {
            $table->increments('id_pembayaran');
            $table->integer('id_transaksi');
            $table->string('metode_pembayaran', 50)->default('TUNAI');
            $table->decimal('jumlah', 15, 2)->default(0);
            $table->decimal('uang_diterima', 15, 2)->default(0);
            $table->decimal('kembalian', 15, 2)->default(0);
            $table->string('status', 20)->default('BERHASIL');
            $table->string('referensi', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->dateTime('tanggal_bayar')->nullable();
            $table->timestamps();
        });
    }

    private function seedSchema(): void
    {
        DB::table('users')->insert([
            ['id_user' => self::ADMIN_ID, 'nama' => 'Administrator', 'email' => 'admin@transistock.com', 'password' => 'x', 'role' => 'admin'],
            ['id_user' => self::MANAGER_ID, 'nama' => 'Manager', 'email' => 'manager@transistock.com', 'password' => 'x', 'role' => 'manager'],
            ['id_user' => self::KASIR_ID, 'nama' => 'Kasir TransiStock', 'email' => 'kasir@transistock.com', 'password' => 'x', 'role' => 'kasir'],
            ['id_user' => self::KASIR_LAIN_ID, 'nama' => 'Kasir Lain', 'email' => 'kasir2@transistock.com', 'password' => 'x', 'role' => 'kasir'],
        ]);

        DB::table('kategori')->insert([
            ['id_kategori' => 1, 'nama_kategori' => 'Snack', 'deskripsi' => '-', 'status' => 'AKTIF'],
        ]);

        DB::table('supplier')->insert([
            ['id_supplier' => 1, 'nama_supplier' => 'PT Contoh', 'alamat' => '-', 'no_telp' => '-', 'email' => 'a@b.c', 'status' => 'AKTIF'],
        ]);

        DB::table('barang')->insert([
            ['id_barang' => 1, 'nama_barang' => 'Silverqueen', 'sku' => 'SQ001', 'id_kategori' => 1, 'id_supplier' => 1, 'harga_modal' => 21300, 'harga_jual' => 24000, 'status' => 'AKTIF'],
            ['id_barang' => 2, 'nama_barang' => 'Pocari Sweet', 'sku' => 'PS001', 'id_kategori' => 1, 'id_supplier' => 1, 'harga_modal' => 6000, 'harga_jual' => 7500, 'status' => 'AKTIF'],
        ]);

        DB::table('stok_barang')->insert([
            ['id_stok' => 1, 'id_barang' => 1, 'lokasi_stok' => 'GUDANG', 'jumlah_stok' => 10],
            ['id_stok' => 2, 'id_barang' => 2, 'lokasi_stok' => 'GUDANG', 'jumlah_stok' => 10],
            ['id_stok' => 3, 'id_barang' => 1, 'lokasi_stok' => 'KASIR', 'jumlah_stok' => 20],
            ['id_stok' => 4, 'id_barang' => 2, 'lokasi_stok' => 'KASIR', 'jumlah_stok' => 20],
        ]);
    }

    private function actingAsRole(string $role, int $id): static
    {
        $user = User::findOrFail($id);

        return $this->withSession(['auth_user' => [
            'id_user' => (int) $user->id_user,
            'nama' => $user->nama,
            'email' => $user->email,
            'role' => $role,
        ]]);
    }

    private function kasir(): static
    {
        return $this->actingAsRole('kasir', self::KASIR_ID);
    }

    // ------------------------------------------------------------------ auth

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/v1/transactions')
            ->assertStatus(401)
            ->assertJson(['success' => false]);
    }

    public function test_admin_dan_manager_tidak_boleh_menulis_transaksi(): void
    {
        $this->actingAsRole('admin', self::ADMIN_ID)
            ->postJson('/api/v1/transactions', [])
            ->assertStatus(403);

        $this->actingAsRole('manager', self::MANAGER_ID)
            ->postJson('/api/v1/transactions', [])
            ->assertStatus(403);
    }

    public function test_admin_dan_manager_boleh_membaca_daftar_transaksi(): void
    {
        $this->kasir()->postJson('/api/v1/transactions')->assertStatus(201);

        $this->actingAsRole('admin', self::ADMIN_ID)
            ->getJson('/api/v1/transactions')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAsRole('manager', self::MANAGER_ID)
            ->getJson('/api/v1/transactions')
            ->assertOk();
    }

    // ------------------------------------------------------- Transactions API

    public function test_transactions_api_crud_lengkap(): void
    {
        // CREATE
        $create = $this->kasir()->postJson('/api/v1/transactions', [])->assertStatus(201);
        $id = $create->json('data.id_transaksi');
        $this->assertSame('DIPROSES', $create->json('data.status'));
        $this->assertSame(0.0, (float) $create->json('data.total'));

        // READ (list + detail)
        $this->kasir()->getJson('/api/v1/transactions')->assertOk()->assertJsonPath('data.0.id_transaksi', $id);
        $this->kasir()->getJson("/api/v1/transactions/{$id}")->assertOk()->assertJsonPath('data.id_transaksi', $id);

        // UPDATE
        $this->kasir()->patchJson("/api/v1/transactions/{$id}", ['tanggal' => '2026-12-17 10:00:00'])
            ->assertOk()
            ->assertJsonPath('data.tanggal', '2026-12-17 10:00:00');

        // DELETE (draft boleh dihapus)
        $this->kasir()->deleteJson("/api/v1/transactions/{$id}")->assertOk();
        $this->assertDatabaseMissing('transaksi', ['id_transaksi' => $id]);
    }

    public function test_kasir_hanya_boleh_mengakses_transaksinya_sendiri(): void
    {
        $id = $this->kasir()->postJson('/api/v1/transactions')->json('data.id_transaksi');

        // Kasir lain tidak boleh melihat / mengubah / menghapus.
        $this->actingAsRole('kasir', self::KASIR_LAIN_ID)
            ->getJson("/api/v1/transactions/{$id}")->assertStatus(404);
        $this->actingAsRole('kasir', self::KASIR_LAIN_ID)
            ->patchJson("/api/v1/transactions/{$id}", ['tanggal' => '2026-01-01 00:00:00'])->assertStatus(404);
        $this->actingAsRole('kasir', self::KASIR_LAIN_ID)
            ->deleteJson("/api/v1/transactions/{$id}")->assertStatus(404);
        $this->actingAsRole('kasir', self::KASIR_LAIN_ID)
            ->getJson('/api/v1/transactions')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_transaksi_selesai_tidak_boleh_dihapus_permanen(): void
    {
        $id = $this->kasir()->postJson('/api/v1/transactions')->json('data.id_transaksi');
        $this->kasir()->postJson("/api/v1/transactions/{$id}/items", ['id_barang' => 1, 'qty' => 1])->assertStatus(201);
        $this->kasir()->postJson("/api/v1/transactions/{$id}/payments", [
            'metode_pembayaran' => 'TUNAI', 'uang_diterima' => 24000,
        ])->assertStatus(201);

        $this->assertSame('SELESAI', Transaksi::find($id)->status);

        $this->kasir()->deleteJson("/api/v1/transactions/{$id}")
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('transaksi', ['id_transaksi' => $id]);
    }

    // -------------------------------------------------- Transaction Items API

    public function test_items_api_crud_dan_total_dihitung_otomatis(): void
    {
        $id = $this->kasir()->postJson('/api/v1/transactions')->json('data.id_transaksi');

        // CREATE item — subtotal & total dihitung sistem
        $item = $this->kasir()->postJson("/api/v1/transactions/{$id}/items", ['id_barang' => 1, 'qty' => 2])
            ->assertStatus(201)
            ->json('data.transaksi');
        $this->assertSame(48000.0, (float) $item['total']);

        $detailId = $this->kasir()->getJson("/api/v1/transactions/{$id}/items")->json('data.items.0.id_detail');

        // READ
        $this->kasir()->getJson("/api/v1/transactions/{$id}/items")->assertOk()->assertJsonCount(1, 'data.items');
        $this->kasir()->getJson("/api/v1/transactions/{$id}/items/{$detailId}")->assertOk()->assertJsonPath('data.qty', 2);

        // UPDATE qty → total dihitung ulang
        $updated = $this->kasir()->patchJson("/api/v1/transactions/{$id}/items/{$detailId}", ['qty' => 5])
            ->assertOk()
            ->json('data.transaksi');
        $this->assertSame(120000.0, (float) $updated['total']);
        $this->assertSame(120000.0, (float) DetailTransaksi::find($detailId)->subtotal);

        // DELETE item → total kembali 0
        $afterDelete = $this->kasir()->deleteJson("/api/v1/transactions/{$id}/items/{$detailId}")
            ->assertOk()
            ->json('data.transaksi');
        $this->assertSame(0.0, (float) $afterDelete['total']);
    }

    public function test_item_ditolak_bila_stok_kasir_tidak_cukup(): void
    {
        $id = $this->kasir()->postJson('/api/v1/transactions')->json('data.id_transaksi');

        $this->kasir()->postJson("/api/v1/transactions/{$id}/items", ['id_barang' => 1, 'qty' => 999])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_item_tidak_boleh_diubah_setelah_transaksi_selesai(): void
    {
        $id = $this->kasir()->postJson('/api/v1/transactions')->json('data.id_transaksi');
        $detailId = $this->kasir()->postJson("/api/v1/transactions/{$id}/items", ['id_barang' => 2, 'qty' => 1])
            ->json('data.transaksi.items.0.id_detail');
        $this->kasir()->postJson("/api/v1/transactions/{$id}/payments", [
            'metode_pembayaran' => 'QRIS',
        ])->assertStatus(201);

        $this->kasir()->patchJson("/api/v1/transactions/{$id}/items/{$detailId}", ['qty' => 3])
            ->assertStatus(422);
        $this->kasir()->deleteJson("/api/v1/transactions/{$id}/items/{$detailId}")
            ->assertStatus(422);
    }

    // ----------------------------------------------- Transaction Payments API

    public function test_payments_api_crud_dan_kembalian_dihitung_sistem(): void
    {
        $id = $this->kasir()->postJson('/api/v1/transactions')->json('data.id_transaksi');
        $this->kasir()->postJson("/api/v1/transactions/{$id}/items", ['id_barang' => 2, 'qty' => 2])->assertStatus(201);

        // CREATE pembayaran sebagian (split payment)
        $first = $this->kasir()->postJson("/api/v1/transactions/{$id}/payments", [
            'metode_pembayaran' => 'TUNAI',
            'jumlah' => 5000,
            'uang_diterima' => 10000,
        ])->assertStatus(201);

        $pembayaranId = $first->json('data.pembayaran.id_pembayaran');
        $this->assertSame(5000.0, (float) $first->json('data.pembayaran.kembalian'));
        $this->assertSame('DIPROSES', $first->json('data.transaksi.status'));
        $this->assertSame(10000.0, (float) $first->json('data.transaksi.sisa_bayar'));

        // READ
        $this->kasir()->getJson("/api/v1/transactions/{$id}/payments")->assertOk()->assertJsonCount(1, 'data.pembayaran');
        $this->kasir()->getJson("/api/v1/transactions/{$id}/payments/{$pembayaranId}")->assertOk();

        // UPDATE nominal + uang diterima → kembalian dihitung ulang
        $updated = $this->kasir()->patchJson("/api/v1/transactions/{$id}/payments/{$pembayaranId}", [
            'jumlah' => 10000,
            'uang_diterima' => 20000,
        ])->assertOk();
        $this->assertSame(10000.0, (float) $updated->json('data.pembayaran.kembalian'));

        // DELETE pembayaran (transaksi masih DIPROSES)
        $this->kasir()->deleteJson("/api/v1/transactions/{$id}/payments/{$pembayaranId}")->assertOk();
        $this->assertDatabaseMissing('transaksi_pembayaran', ['id_pembayaran' => $pembayaranId]);
    }

    public function test_pembayaran_lunas_memfinalisasi_dan_mengurangi_stok_kasir(): void
    {
        $stokAwal = (int) StokBarang::where('id_barang', 1)->where('lokasi_stok', 'KASIR')->value('jumlah_stok');

        $id = $this->kasir()->postJson('/api/v1/transactions')->json('data.id_transaksi');
        $this->kasir()->postJson("/api/v1/transactions/{$id}/items", ['id_barang' => 1, 'qty' => 3])->assertStatus(201);

        $result = $this->kasir()->postJson("/api/v1/transactions/{$id}/payments", [
            'metode_pembayaran' => 'TUNAI',
            'uang_diterima' => 100000,
        ])->assertStatus(201);

        $this->assertSame('SELESAI', $result->json('data.transaksi.status'));
        $this->assertSame(28000.0, (float) $result->json('data.pembayaran.kembalian'));

        // Stok kasir berkurang 3 unit.
        $this->assertSame(
            $stokAwal - 3,
            (int) StokBarang::where('id_barang', 1)->where('lokasi_stok', 'KASIR')->value('jumlah_stok')
        );

        // Riwayat stok tercatat sebagai PENJUALAN.
        $this->assertDatabaseHas('riwayat_stok', [
            'id_barang' => 1,
            'jenis' => 'PENJUALAN',
            'lokasi' => 'KASIR',
            'referensi_tabel' => 'transaksi',
            'referensi_id' => $id,
        ]);
    }

    public function test_pembatalan_transaksi_selesai_mengembalikan_stok(): void
    {
        $stokAwal = (int) StokBarang::where('id_barang', 1)->where('lokasi_stok', 'KASIR')->value('jumlah_stok');

        $id = $this->kasir()->postJson('/api/v1/transactions')->json('data.id_transaksi');
        $this->kasir()->postJson("/api/v1/transactions/{$id}/items", ['id_barang' => 1, 'qty' => 4])->assertStatus(201);
        $this->kasir()->postJson("/api/v1/transactions/{$id}/payments", [
            'metode_pembayaran' => 'QRIS',
        ])->assertStatus(201);

        $this->assertSame($stokAwal - 4, (int) StokBarang::where('id_barang', 1)->where('lokasi_stok', 'KASIR')->value('jumlah_stok'));

        // Batalkan → status REFUND dan stok kembali.
        $cancelled = $this->kasir()->postJson("/api/v1/transactions/{$id}/cancel")->assertOk();
        $this->assertSame('REFUND', $cancelled->json('data.status'));
        $this->assertSame($stokAwal, (int) StokBarang::where('id_barang', 1)->where('lokasi_stok', 'KASIR')->value('jumlah_stok'));

        // Pembayaran ditandai DIBATALKAN.
        $this->assertDatabaseHas('transaksi_pembayaran', [
            'id_transaksi' => $id,
            'status' => 'DIBATALKAN',
        ]);
    }

    public function test_transaksi_selesai_tidak_boleh_dihapus_permanen_dan_tidak_boleh_dibayar_lagi(): void
    {
        $id = $this->kasir()->postJson('/api/v1/transactions')->json('data.id_transaksi');
        $this->kasir()->postJson("/api/v1/transactions/{$id}/items", ['id_barang' => 2, 'qty' => 1])->assertStatus(201);
        $this->kasir()->postJson("/api/v1/transactions/{$id}/payments", ['metode_pembayaran' => 'QRIS'])->assertStatus(201);

        $this->kasir()->deleteJson("/api/v1/transactions/{$id}")->assertStatus(422);
        $this->kasir()->postJson("/api/v1/transactions/{$id}/payments", ['metode_pembayaran' => 'QRIS'])->assertStatus(422);
        $this->kasir()->patchJson("/api/v1/transactions/{$id}", ['status' => 'DIPROSES'])->assertStatus(422);
    }

    // ------------------------------------------------------------ Integrasi

    public function test_checkout_endpoint_transaksi_lengkap_sekali_panggil(): void
    {
        $stokAwal = (int) StokBarang::where('id_barang', 2)->where('lokasi_stok', 'KASIR')->value('jumlah_stok');

        $result = $this->kasir()->postJson('/api/v1/transactions', [
            'items' => [
                ['id_barang' => 2, 'qty' => 2],
                ['id_barang' => 1, 'qty' => 1],
            ],
            'pembayaran' => [
                'metode_pembayaran' => 'TUNAI',
                'uang_diterima' => 50000,
            ],
        ])->assertStatus(201);

        // 2 × 7.500 + 1 × 24.000 = 39.000
        $this->assertSame(39000.0, (float) $result->json('data.total'));
        $this->assertSame('SELESAI', $result->json('data.status'));
        $this->assertSame(11000.0, (float) $result->json('data.kembalian'));
        $this->assertCount(2, $result->json('data.items'));
        $this->assertCount(1, $result->json('data.pembayaran'));
        $this->assertSame($stokAwal - 2, (int) StokBarang::where('id_barang', 2)->where('lokasi_stok', 'KASIR')->value('jumlah_stok'));
    }

    public function test_uang_diterima_kurang_dari_total_ditolak(): void
    {
        $id = $this->kasir()->postJson('/api/v1/transactions')->json('data.id_transaksi');
        $this->kasir()->postJson("/api/v1/transactions/{$id}/items", ['id_barang' => 1, 'qty' => 1])->assertStatus(201);

        $this->kasir()->postJson("/api/v1/transactions/{$id}/payments", [
            'metode_pembayaran' => 'TUNAI',
            'uang_diterima' => 1000,
        ])->assertStatus(422)->assertJsonPath('success', false);
    }
}
