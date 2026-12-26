<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Uji REST API modul Manager:
 *   - Products, Categories, Suppliers (3 resource CRUD penuh)
 *   - Stocks + stock-movements + adjust (monitoring & stock opname)
 *   - Reports sales & performance
 */
class ManagerApiTest extends TestCase
{
    private const ADMIN_ID = 1;
    private const MANAGER_ID = 2;
    private const KASIR_ID = 3;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();
        $this->seedData();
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
        });

        Schema::create('kategori', function (Blueprint $table) {
            $table->increments('id_kategori');
            $table->string('nama_kategori', 100);
            $table->text('deskripsi')->nullable();
            $table->string('status', 20)->default('AKTIF');
            $table->string('foto', 255)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('supplier', function (Blueprint $table) {
            $table->increments('id_supplier');
            $table->string('nama_supplier', 100);
            $table->text('alamat')->nullable();
            $table->string('no_telp', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('status', 20)->default('AKTIF');
            $table->timestamp('created_at')->nullable();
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
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->foreign('id_kategori')->references('id_kategori')->on('kategori');
            $table->foreign('id_supplier')->references('id_supplier')->on('supplier');
        });

        Schema::create('stok_barang', function (Blueprint $table) {
            $table->increments('id_stok');
            $table->integer('id_barang');
            $table->string('lokasi_stok', 20);
            $table->integer('jumlah_stok')->default(0);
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

        Schema::create('barang_masuk', function (Blueprint $table) {
            $table->increments('id_masuk');
            $table->string('kode_masuk', 50)->unique();
            $table->dateTime('tanggal_masuk')->nullable();
            $table->integer('id_supplier');
            $table->integer('id_user');
            $table->text('catatan')->nullable();
            $table->integer('id_pemeriksaan')->nullable();
        });

        Schema::create('detail_barang_masuk', function (Blueprint $table) {
            $table->increments('id_detail_masuk');
            $table->integer('id_masuk');
            $table->integer('id_barang');
            $table->integer('jumlah');
            $table->decimal('harga_beli', 12, 2);
            $table->integer('id_detail_pemesanan')->nullable();
        });

        Schema::create('barang_keluar', function (Blueprint $table) {
            $table->increments('id_keluar');
            $table->string('kode_keluar', 50)->unique();
            $table->dateTime('tanggal_keluar')->nullable();
            $table->integer('id_user');
            $table->string('lokasi_stok', 20);
            $table->text('alasan')->nullable();
        });

        Schema::create('detail_barang_keluar', function (Blueprint $table) {
            $table->increments('id_detail_keluar');
            $table->integer('id_keluar');
            $table->integer('id_barang');
            $table->integer('jumlah');
        });

        Schema::create('distribusi_stok', function (Blueprint $table) {
            $table->increments('id_distribusi');
            $table->string('kode_distribusi', 50)->unique();
            $table->dateTime('tanggal_distribusi')->nullable();
            $table->integer('id_user');
            $table->text('catatan')->nullable();
        });

        Schema::create('detail_distribusi', function (Blueprint $table) {
            $table->increments('id_detail_distribusi');
            $table->integer('id_distribusi');
            $table->integer('id_barang');
            $table->integer('jumlah');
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

            $table->foreign('id_barang')->references('id_barang')->on('barang');
        });
    }

    private function seedData(): void
    {
        DB::table('users')->insert([
            ['id_user' => self::ADMIN_ID, 'nama' => 'Administrator', 'email' => 'admin@transistock.com', 'password' => 'x', 'role' => 'admin'],
            ['id_user' => self::MANAGER_ID, 'nama' => 'Manager', 'email' => 'manager@transistock.com', 'password' => 'x', 'role' => 'manager'],
            ['id_user' => self::KASIR_ID, 'nama' => 'Kasir', 'email' => 'kasir@transistock.com', 'password' => 'x', 'role' => 'kasir'],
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
            ['id_stok' => 2, 'id_barang' => 2, 'lokasi_stok' => 'GUDANG', 'jumlah_stok' => 20],
            ['id_stok' => 3, 'id_barang' => 1, 'lokasi_stok' => 'KASIR', 'jumlah_stok' => 5],
            ['id_stok' => 4, 'id_barang' => 2, 'lokasi_stok' => 'KASIR', 'jumlah_stok' => 8],
        ]);

        DB::table('transaksi')->insert([
            [
                'id_transaksi' => 1, 'kode_transaksi' => 'TRX-TEST-001', 'id_user' => self::KASIR_ID,
                'tanggal' => now()->toDateTimeString(), 'total' => 48000, 'metode_pembayaran' => 'TUNAI',
                'status' => 'SELESAI', 'uang_diterima' => 50000, 'kembalian' => 2000,
            ],
        ]);

        DB::table('detail_transaksi')->insert([
            [
                'id_detail' => 1, 'id_transaksi' => 1, 'id_barang' => 1, 'qty' => 2,
                'harga' => 24000, 'harga_modal' => 21300, 'subtotal' => 48000,
            ],
        ]);
    }

    private function manager(): static
    {
        return $this->withSession(['auth_user' => [
            'id_user' => self::MANAGER_ID, 'nama' => 'Manager',
            'email' => 'manager@transistock.com', 'role' => 'manager',
        ]]);
    }

    private function admin(): static
    {
        return $this->withSession(['auth_user' => [
            'id_user' => self::ADMIN_ID, 'nama' => 'Administrator',
            'email' => 'admin@transistock.com', 'role' => 'admin',
        ]]);
    }

    private function kasir(): static
    {
        return $this->withSession(['auth_user' => [
            'id_user' => self::KASIR_ID, 'nama' => 'Kasir',
            'email' => 'kasir@transistock.com', 'role' => 'kasir',
        ]]);
    }

    // -------------------------------------------------------------- akses

    public function test_manager_api_butuh_login(): void
    {
        $this->getJson('/api/v1/manager/products')->assertStatus(401);
    }

    public function test_hanya_manager_yang_boleh_akses_modul_manager(): void
    {
        $this->admin()->getJson('/api/v1/manager/products')->assertStatus(403);
        $this->kasir()->postJson('/api/v1/manager/categories', [])->assertStatus(403);
        $this->admin()->getJson('/api/v1/manager/stocks')->assertStatus(403);
        $this->kasir()->getJson('/api/v1/manager/reports/sales')->assertStatus(403);
    }

    public function test_manager_tidak_boleh_akses_modul_admin(): void
    {
        $this->manager()->getJson('/api/v1/admin/products')->assertStatus(403);
        $this->manager()->postJson('/api/v1/admin/products', [])->assertStatus(403);
    }

    // -------------------------------------------------------- products CRUD

    public function test_manager_products_crud(): void
    {
        // CREATE
        $create = $this->manager()->postJson('/api/v1/manager/products', [
            'nama_barang' => 'Teh Botol',
            'sku' => 'TB001',
            'id_kategori' => 1,
            'id_supplier' => 1,
            'harga_modal' => 4000,
            'harga_jual' => 5000,
            'stok_gudang' => 30,
        ])->assertStatus(201);

        $id = $create->json('data.id_barang');
        $this->assertSame('Teh Botol', $create->json('data.nama_barang'));
        $this->assertSame(30, $create->json('data.stok.gudang'));

        // READ list + detail
        $this->manager()->getJson('/api/v1/manager/products')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);
        $this->manager()->getJson("/api/v1/manager/products/{$id}")
            ->assertOk()
            ->assertJsonPath('data.sku', 'TB001');

        // filter & search
        $this->manager()->getJson('/api/v1/manager/products?q=Teh')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        // UPDATE
        $this->manager()->patchJson("/api/v1/manager/products/{$id}", ['harga_jual' => 6000, 'status' => 'NONAKTIF'])
            ->assertOk()
            ->assertJsonPath('data.harga_jual', 6000)
            ->assertJsonPath('data.status', 'NONAKTIF');

        // DELETE
        $this->manager()->deleteJson("/api/v1/manager/products/{$id}")->assertOk();
        $this->assertDatabaseMissing('barang', ['id_barang' => $id]);
    }

    // ------------------------------------------------ categories & suppliers

    public function test_manager_categories_crud(): void
    {
        $create = $this->manager()->postJson('/api/v1/manager/categories', [
            'nama_kategori' => 'Minuman', 'deskripsi' => 'Minuman segar',
        ])->assertStatus(201);
        $id = $create->json('data.id_kategori');
        $this->assertSame('AKTIF', $create->json('data.status'));

        $this->manager()->getJson('/api/v1/manager/categories')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
        $this->manager()->getJson("/api/v1/manager/categories/{$id}")->assertOk();

        $this->manager()->patchJson("/api/v1/manager/categories/{$id}", ['nama_kategori' => 'Minuman Dingin'])
            ->assertOk()
            ->assertJsonPath('data.nama_kategori', 'Minuman Dingin');

        $this->manager()->deleteJson("/api/v1/manager/categories/{$id}")->assertOk();
        $this->assertDatabaseMissing('kategori', ['id_kategori' => $id]);
    }

    public function test_manager_suppliers_crud(): void
    {
        $create = $this->manager()->postJson('/api/v1/manager/suppliers', [
            'nama_supplier' => 'CV Baru', 'alamat' => 'Bandung', 'no_telp' => '08123', 'email' => 'cv@baru.id',
        ])->assertStatus(201);
        $id = $create->json('data.id_supplier');

        $this->manager()->getJson('/api/v1/manager/suppliers')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
        $this->manager()->getJson("/api/v1/manager/suppliers/{$id}")
            ->assertOk()
            ->assertJsonPath('data.nama_supplier', 'CV Baru');

        $this->manager()->patchJson("/api/v1/manager/suppliers/{$id}", ['no_telp' => '08999'])
            ->assertOk()
            ->assertJsonPath('data.no_telp', '08999');

        $this->manager()->deleteJson("/api/v1/manager/suppliers/{$id}")->assertOk();
        $this->assertDatabaseMissing('supplier', ['id_supplier' => $id]);
    }

    // -------------------------------------------------- monitoring stok

    public function test_manager_stocks_monitoring_dan_adjust(): void
    {
        $this->manager()->getJson('/api/v1/manager/stocks')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.total_gudang', 30)
            ->assertJsonPath('meta.total_kasir', 13)
            ->assertJsonPath('data.0.sku', 'PS001')
            ->assertJsonPath('data.0.stok_gudang', 20)
            ->assertJsonPath('data.0.stok_kasir', 8);

        $this->manager()->getJson('/api/v1/manager/stocks?q=Silver')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->manager()->getJson('/api/v1/manager/stocks/1')
            ->assertOk()
            ->assertJsonPath('data.id_barang', 1)
            ->assertJsonPath('data.stok_gudang', 10)
            ->assertJsonPath('data.stok_kasir', 5)
            ->assertJsonPath('data.total_stok', 15);

        // stock opname oleh manager
        $this->manager()->putJson('/api/v1/manager/stocks/1/adjust', [
            'jumlah_stok' => 12,
            'keterangan' => 'Stock opname',
        ])->assertOk()
            ->assertJsonPath('data.stok_sebelum', 10)
            ->assertJsonPath('data.jumlah_stok', 12)
            ->assertJsonPath('data.selisih', 2);

        $this->assertSame(12, (int) DB::table('stok_barang')->where('id_stok', 1)->value('jumlah_stok'));
        $this->assertDatabaseHas('riwayat_stok', [
            'jenis' => 'PENYESUAIAN',
            'id_user' => self::MANAGER_ID,
            'referensi_tabel' => 'stok_barang',
            'referensi_id' => 1,
        ]);

        $this->manager()->getJson('/api/v1/manager/stock-movements')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.jenis', 'PENYESUAIAN');
    }

    // ---------------------------------------------------------- laporan

    public function test_manager_reports_sales_dan_performance(): void
    {
        $sales = $this->manager()->getJson('/api/v1/manager/reports/sales')
            ->assertOk()
            ->assertJsonPath('meta.summary.revenue', 48000)
            ->assertJsonPath('meta.summary.transactions', 1)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.kode_transaksi', 'TRX-TEST-001')
            ->assertJsonPath('data.0.nama_kasir', 'Kasir');

        $this->assertNotNull($sales->json('meta.tanggal_mulai'));
        $this->assertNotNull($sales->json('meta.tanggal_akhir'));

        $this->manager()->getJson('/api/v1/manager/reports/performance')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id_barang', 1)
            ->assertJsonPath('data.0.total_terjual', 2)
            ->assertJsonPath('data.0.omzet', 48000)
            ->assertJsonPath('data.0.laba_kotor', 5400);
    }

    // --------------------------------------------------- edge case & validasi

    public function test_semua_endpoint_tulis_manager_menolak_role_selain_manager(): void
    {
        $endpoints = [
            ['postJson', '/api/v1/manager/products'],
            ['putJson', '/api/v1/manager/products/1'],
            ['deleteJson', '/api/v1/manager/products/1'],
            ['postJson', '/api/v1/manager/categories'],
            ['putJson', '/api/v1/manager/categories/1'],
            ['deleteJson', '/api/v1/manager/categories/1'],
            ['postJson', '/api/v1/manager/suppliers'],
            ['putJson', '/api/v1/manager/suppliers/1'],
            ['deleteJson', '/api/v1/manager/suppliers/1'],
            ['putJson', '/api/v1/manager/stocks/1/adjust'],
        ];

        foreach ($endpoints as [$method, $url]) {
            $this->admin()->{$method}($url, [])->assertStatus(403);
            $this->kasir()->{$method}($url, [])->assertStatus(403);
        }
    }

    public function test_manager_endpoint_404_untuk_data_tidak_ada(): void
    {
        $this->manager()->getJson('/api/v1/manager/products/9999')->assertStatus(404);
        $this->manager()->patchJson('/api/v1/manager/products/9999', ['nama_barang' => 'X'])->assertStatus(404);
        $this->manager()->deleteJson('/api/v1/manager/products/9999')->assertStatus(404);
        $this->manager()->getJson('/api/v1/manager/categories/9999')->assertStatus(404);
        $this->manager()->patchJson('/api/v1/manager/categories/9999', ['nama_kategori' => 'X'])->assertStatus(404);
        $this->manager()->deleteJson('/api/v1/manager/categories/9999')->assertStatus(404);
        $this->manager()->getJson('/api/v1/manager/suppliers/9999')->assertStatus(404);
        $this->manager()->patchJson('/api/v1/manager/suppliers/9999', ['nama_supplier' => 'X'])->assertStatus(404);
        $this->manager()->deleteJson('/api/v1/manager/suppliers/9999')->assertStatus(404);
        $this->manager()->getJson('/api/v1/manager/stocks/9999')->assertStatus(404);
        $this->manager()->putJson('/api/v1/manager/stocks/9999/adjust', ['jumlah_stok' => 1])->assertStatus(404);
    }

    public function test_validasi_products_categories_suppliers(): void
    {
        // product: field wajib & aturan harga
        $this->manager()->postJson('/api/v1/manager/products', [])->assertStatus(422);
        $this->manager()->postJson('/api/v1/manager/products', [
            'nama_barang' => 'Rugi', 'sku' => 'RG001', 'id_kategori' => 1, 'id_supplier' => 1,
            'harga_modal' => 5000, 'harga_jual' => 1000,
        ])->assertStatus(422);

        // SKU duplikat
        $this->manager()->postJson('/api/v1/manager/products', [
            'nama_barang' => 'Dup', 'sku' => 'SQ001', 'id_kategori' => 1, 'id_supplier' => 1,
            'harga_modal' => 1000, 'harga_jual' => 2000,
        ])->assertStatus(422);

        // update parsial: harga jual di bawah harga modal ditolak
        $this->manager()->patchJson('/api/v1/manager/products/1', ['harga_jual' => 10000])->assertStatus(422);
        $this->manager()->patchJson('/api/v1/manager/products/1', ['harga_modal' => 30000])->assertStatus(422);

        // category duplikat & field wajib
        $this->manager()->postJson('/api/v1/manager/categories', ['nama_kategori' => 'Snack'])->assertStatus(422);
        $this->manager()->postJson('/api/v1/manager/categories', [])->assertStatus(422);

        // supplier email tidak valid & field wajib
        $this->manager()->postJson('/api/v1/manager/suppliers', ['nama_supplier' => 'X', 'email' => 'bukan-email'])->assertStatus(422);
        $this->manager()->postJson('/api/v1/manager/suppliers', [])->assertStatus(422);
    }

    public function test_manager_delete_data_terpakai_dinonaktifkan(): void
    {
        // Barang #1 dipakai detail_transaksi -> FK menolak delete -> NONAKTIF
        $this->manager()->deleteJson('/api/v1/manager/products/1')
            ->assertOk()
            ->assertJsonPath('data.status', 'NONAKTIF');
        $this->assertDatabaseHas('barang', ['id_barang' => 1, 'status' => 'NONAKTIF']);

        // Kategori #1 dipakai barang -> NONAKTIF
        $this->manager()->deleteJson('/api/v1/manager/categories/1')
            ->assertOk()
            ->assertJsonPath('data.status', 'NONAKTIF');
        $this->assertDatabaseHas('kategori', ['id_kategori' => 1, 'status' => 'NONAKTIF']);

        // Supplier #1 dipakai barang -> NONAKTIF
        $this->manager()->deleteJson('/api/v1/manager/suppliers/1')
            ->assertOk()
            ->assertJsonPath('data.status', 'NONAKTIF');
        $this->assertDatabaseHas('supplier', ['id_supplier' => 1, 'status' => 'NONAKTIF']);
    }

    public function test_manager_update_bisa_pakai_put_dan_patch(): void
    {
        $this->manager()->putJson('/api/v1/manager/products/2', ['nama_barang' => 'Pocari Baru'])
            ->assertOk()->assertJsonPath('data.nama_barang', 'Pocari Baru');
        $this->manager()->patchJson('/api/v1/manager/categories/1', ['deskripsi' => 'Camilan'])
            ->assertOk()->assertJsonPath('data.deskripsi', 'Camilan');
        $this->manager()->putJson('/api/v1/manager/suppliers/1', ['no_telp' => '08111'])
            ->assertOk()->assertJsonPath('data.no_telp', '08111');
    }

    public function test_stock_adjust_no_change_dan_validasi(): void
    {
        // jumlah sama -> tidak membuat riwayat
        $this->manager()->putJson('/api/v1/manager/stocks/1/adjust', ['jumlah_stok' => 10])
            ->assertOk()
            ->assertJsonPath('message', 'Jumlah stok tidak berubah.');
        $this->assertDatabaseCount('riwayat_stok', 0);

        // negatif, non-integer, dan kosong -> 422
        $this->manager()->putJson('/api/v1/manager/stocks/1/adjust', ['jumlah_stok' => -5])->assertStatus(422);
        $this->manager()->putJson('/api/v1/manager/stocks/1/adjust', ['jumlah_stok' => 'abc'])->assertStatus(422);
        $this->manager()->putJson('/api/v1/manager/stocks/1/adjust', [])->assertStatus(422);
    }

    public function test_stock_movements_filter_dan_validasi_tanggal(): void
    {
        DB::table('riwayat_stok')->insert([
            ['id_riwayat' => 1, 'id_barang' => 1, 'id_user' => self::MANAGER_ID, 'jenis' => 'PENYESUAIAN', 'lokasi' => 'GUDANG', 'jumlah' => 2, 'stok_sebelum' => 10, 'stok_sesudah' => 12, 'referensi_tabel' => 'stok_barang', 'referensi_id' => 1, 'keterangan' => 'A', 'tanggal' => now()->subDay()->toDateTimeString()],
            ['id_riwayat' => 2, 'id_barang' => 2, 'id_user' => self::MANAGER_ID, 'jenis' => 'BARANG_MASUK', 'lokasi' => 'KASIR', 'jumlah' => 5, 'stok_sebelum' => 8, 'stok_sesudah' => 13, 'referensi_tabel' => 'barang_masuk', 'referensi_id' => 1, 'keterangan' => 'B', 'tanggal' => now()->toDateTimeString()],
        ]);

        $this->manager()->getJson('/api/v1/manager/stock-movements')
            ->assertOk()->assertJsonPath('meta.total', 2);
        $this->manager()->getJson('/api/v1/manager/stock-movements?jenis=barang_masuk')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id_riwayat', 2);
        $this->manager()->getJson('/api/v1/manager/stock-movements?lokasi=GUDANG')
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->manager()->getJson('/api/v1/manager/stock-movements?id_barang=1')
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->manager()->getJson('/api/v1/manager/stock-movements?tanggal_mulai='.now()->toDateString())
            ->assertOk()->assertJsonPath('meta.total', 1);

        $this->manager()->getJson('/api/v1/manager/stock-movements?tanggal_mulai=2026-12-20&tanggal_akhir=2026-12-10')->assertStatus(422);
        $this->manager()->getJson('/api/v1/manager/stock-movements?tanggal_mulai=bukan-tanggal')->assertStatus(422);
    }

    public function test_reports_rentang_tanggal_dan_validasi(): void
    {
        // rentang di luar data -> kosong
        $this->manager()->getJson('/api/v1/manager/reports/sales?tanggal_mulai=2020-01-01&tanggal_akhir=2020-01-31')
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.summary.revenue', 0)
            ->assertJsonPath('meta.summary.transactions', 0);

        $this->manager()->getJson('/api/v1/manager/reports/performance?tanggal_mulai=2020-01-01&tanggal_akhir=2020-01-31')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        // tanggal akhir < tanggal mulai & format salah -> 422
        $this->manager()->getJson('/api/v1/manager/reports/sales?tanggal_mulai=2026-12-20&tanggal_akhir=2026-12-10')->assertStatus(422);
        $this->manager()->getJson('/api/v1/manager/reports/performance?tanggal_mulai=2026-12-20&tanggal_akhir=2026-12-10')->assertStatus(422);
        $this->manager()->getJson('/api/v1/manager/reports/sales?tanggal_mulai=bukan-tanggal')->assertStatus(422);
    }
}
